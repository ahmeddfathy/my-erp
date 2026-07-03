<?php

namespace App\Modules\Accounting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Collection;
use App\Modules\Accounting\Models\Revenue;
use App\Modules\Accounting\Resources\AccountingCollectionRecordResource;
use App\Modules\Accounting\Services\CashAccountLedgerService;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Resources\OrderAccountingResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CollectionController extends Controller
{
    public function __construct(
        protected CashAccountLedgerService $ledger,
    ) {}
    /**
     * GET /accounting/collections
     * PRD §17.4 — الأوردرات المسلمة التي تحتاج اعتماد المحاسب
     */
    public function index(Request $request)
    {
        $query = Collection::with(['order.store', 'order.items.variant.product', 'order.shippingCompany', 'order.returns', 'order.exchanges', 'approver', 'creator', 'order.shipment'])
            ->latest();

        if ($request->financial_status) $query->where('financial_status', $request->financial_status);
        if ($request->date_from)        $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->date_to)          $query->whereDate('created_at', '<=', $request->date_to);

        $perPage = min(100, max(1, (int) $request->get('per_page', 20)));
        $paginated = $query->paginate($perPage);

        return response()->json([
            'data' => AccountingCollectionRecordResource::collection($paginated->items()),
            'total' => $paginated->total(),
            'per_page' => $paginated->perPage(),
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
        ]);
    }

    /**
     * GET /accounting/collections/pending
     * Orders delivered but NOT yet approved by accountant
     */
    public function pending()
    {
        $baseQuery = Order::withoutGlobalScope('active')
            ->whereDoesntHave('collection')
            ->where(function ($query) {
                $query->whereIn('current_status', [
                    'delivered',
                    'returned',
                    'return_completed',
                    'exchange_completed',
                    'exchanged',
                    'refunded',
                ])->orWhereHas('shipment', function ($shipmentQuery) {
                    $shipmentQuery->whereNotNull('bosta_cashout_id');
                });
            });

        $deliveredOrders = (clone $baseQuery)
            ->with(['store', 'items.variant.product', 'shippingCompany', 'shipment.company', 'returns', 'exchanges'])
            ->latest()
            ->paginate(200);

        // Fetch slim data for all pending records to calculate overall stats in a lightweight way
        $allPendingData = (clone $baseQuery)
            ->with(['shipment:id,bosta_net_value,bosta_payment_status'])
            ->get(['id', 'shipment_id', 'remaining_amount']);

        $totalRemainingOverall = 0;
        $paidByShippingCompanyCount = 0;
        $paidByShippingCompanyAmount = 0;

        foreach ($allPendingData as $ord) {
            $shipment = $ord->shipment;
            $net = $shipment ? $shipment->bosta_net_value : null;

            // Use settlement bosta_net_value if available, else default to order remaining_amount
            $amount = ($net !== null && $net !== '') ? max(0, (float) $net) : (float) $ord->remaining_amount;
            $totalRemainingOverall += $amount;

            // If shipment payment status is marked as paid by the carrier
            $isPaid = $shipment && strtolower($shipment->bosta_payment_status) === 'paid';
            if ($isPaid) {
                $paidByShippingCompanyCount++;
                $paidByShippingCompanyAmount += $amount;
            }
        }

        return response()->json([
            'data' => OrderAccountingResource::collection($deliveredOrders->items()),
            'total' => $deliveredOrders->total(),
            'per_page' => $deliveredOrders->perPage(),
            'current_page' => $deliveredOrders->currentPage(),
            'last_page' => $deliveredOrders->lastPage(),
            'stats' => [
                'total_remaining_overall' => $totalRemainingOverall,
                'paid_by_shipping_company_count' => $paidByShippingCompanyCount,
                'paid_by_shipping_company_amount' => $paidByShippingCompanyAmount,
            ]
        ]);
    }

    /**
     * POST /accounting/collections
     * PRD §7.11 + §17.4 — المحاسب يعتمد حالة الأوردر النهائية
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id'          => 'required|exists:orders,id',
            'financial_status'  => 'required|in:collected,returned,exchanged',
            'collected_amount'  => 'nullable|numeric|min:0',
            'shipping_cost'     => 'nullable|numeric|min:0',
            'notes'               => 'nullable|string',
            'cash_account_id'     => 'nullable|exists:cash_accounts,id',
        ]);

        $order = Order::withoutGlobalScope('active')->with('shipment')->findOrFail($validated['order_id']);

        // Order must have been delivered at some point. Allow delivered + statuses that imply delivery already happened
        // (return/exchange request, completed, etc.) so the accountant can still settle the money on those.
        $allowedStatuses = [
            'delivered',
            'returned',
            'return_requested', 'exchange_requested',
            'return_completed', 'exchange_completed',
            'exchanged', 'refunded',
        ];
        if (!in_array($order->current_status, $allowedStatuses, true)) {
            return response()->json([
                'message' => 'لا يمكن تسجيل تحصيل لأوردر في حالته الحالية. لازم يكون متسلم أو في مسار استرجاع/استبدال.',
            ], 422);
        }

        // Prevent duplicate collection — Req 19.2, 19.3
        if (Collection::where('order_id', $order->id)->exists()) {
            return response()->json(['message' => 'This order already has a collection record'], 422);
        }

        DB::beginTransaction();
        try {
            // Calculate shipping cost diff
            $shipment = $order->shipment;
            $expectedShippingCost = (float) ($order->shipping_cost ?? 0);
            $providerTotalFees = $shipment?->bosta_total_fees !== null ? (float) $shipment->bosta_total_fees : null;
            $netValue = $shipment?->bosta_net_value !== null ? (float) $shipment->bosta_net_value : null;
            $actualShippingCost = $validated['shipping_cost'] ?? $providerTotalFees ?? $expectedShippingCost;
            $shippingDiff = $actualShippingCost - $expectedShippingCost;
            $collectedAmount = (isset($validated['collected_amount']) && $validated['collected_amount'] !== '')
                ? $validated['collected_amount']
                : ($validated['financial_status'] === 'returned' ? 0 : ($netValue !== null ? max(0, $netValue) : $order->remaining_amount));

            $collection = Collection::create([
                'order_id'          => $order->id,
                'shipment_id'       => $shipment?->id,
                'financial_status'  => $validated['financial_status'],
                'source'            => $shipment?->bosta_cashout_id ? 'shipping_cashout' : null,
                'external_reference'=> $shipment?->bosta_cashout_id,
                'collected_amount'  => $collectedAmount,
                'gross_cod_amount'  => $shipment?->bosta_cod,
                'net_collected_amount' => $netValue,
                'shipping_cost'     => $actualShippingCost,
                'shipping_cost_diff'=> $shippingDiff,
                'provider_total_fees' => $providerTotalFees,
                'provider_payload'  => $shipment?->bosta_financial_payload,
                'reconciled_at'     => $shipment?->bosta_financial_reconciled_at,
                'notes'             => $validated['notes'] ?? null,
                'approved_by'       => auth()->id(),
                'approved_at'       => now(),
                'created_by'        => auth()->id(),
            ]);



            // Auto-create revenue if collected
            if ($validated['financial_status'] === 'collected') {
                $retailCatId = \App\Modules\Accounting\Models\RevenueCategory::where('name', 'مبيعات التجزئة')->value('id');
                if (!$retailCatId) {
                    $retailCatId = \App\Modules\Accounting\Models\RevenueCategory::create([
                        'name' => 'مبيعات التجزئة',
                        'color' => '#16a34a',
                        'icon' => 'shopping-cart',
                        'created_by' => auth()->id() ?? \App\Models\User::first()?->id ?? 1,
                    ])->id;
                }

                $revenue = Revenue::create([
                    'order_id'        => $order->id,
                    'cash_account_id' => $validated['cash_account_id'] ?? null,
                    'category_id'     => $retailCatId,
                    'type'            => 'collection',
                    'amount'          => $collection->collected_amount,
                    'description'     => 'تحصيل الطلب ' . $order->order_number,
                    'collected_at'    => now(),
                    'created_by'      => auth()->id(),
                ]);
                $this->ledger->reapplyRevenue($revenue->fresh());
            }

            // Auto-create expense for shipping cost
            if (in_array($validated['financial_status'], ['collected', 'returned', 'exchanged'], true) && $actualShippingCost > 0) {
                $shippingCatId = \App\Modules\Accounting\Models\ExpenseCategory::where('name', 'شحن وتوصيل')
                    ->orWhere('name', 'مصاريف الشحن')
                    ->value('id');
                
                if (!$shippingCatId) {
                    $shippingCatId = \App\Modules\Accounting\Models\ExpenseCategory::create([
                        'name' => 'مصاريف الشحن',
                        'color' => '#dc2626',
                        'icon' => 'truck',
                        'created_by' => auth()->id(),
                    ])->id;
                }

                $expenseDesc = match ($validated['financial_status']) {
                    'returned'  => 'تكلفة شحن مرتجع الأوردر ',
                    'exchanged' => 'تكلفة شحن استبدال الأوردر ',
                    default     => 'تكلفة شحن وتوصيل الأوردر ',
                };

                $subCategory = match ($validated['financial_status']) {
                    'returned'  => 'bosta_return_cashout',
                    'exchanged' => 'bosta_exchange_cashout',
                    default     => 'bosta_delivery_cashout',
                };

                $expense = \App\Modules\Accounting\Models\Expense::create([
                    'category_id'     => $shippingCatId,
                    'category'        => 'مصاريف الشحن',
                    'sub_category'    => $subCategory,
                    'amount'          => $actualShippingCost,
                    'description'     => $expenseDesc . $order->order_number . ($shipment?->bosta_cashout_id ? ' (Cashout: ' . $shipment->bosta_cashout_id . ')' : ''),
                    'cash_account_id' => $validated['cash_account_id'] ?? null,
                    'expense_date'    => now(),
                    'expense_scope'   => 'business',
                    'reference_type'  => 'collection',
                    'reference_id'    => $collection->id,
                    'created_by'      => auth()->id(),
                ]);

                if ($expense->cash_account_id) {
                    $this->ledger->reapplyExpense($expense->fresh());
                }
            }

            DB::commit();

            return response()->json([
                'message'    => 'Collection recorded — order is now financially closed',
                'collection' => new AccountingCollectionRecordResource($collection->load(['order.store', 'order.items.variant.product'])),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * POST /accounting/collections/bulk
     * Approve multiple pending collections at once
     */
    public function bulkStore(Request $request)
    {
        $validated = $request->validate([
            'orders'                    => 'required|array|min:1',
            'orders.*.order_id'         => 'required|exists:orders,id',
            'orders.*.financial_status' => 'required|in:collected,returned,exchanged',
            'orders.*.collected_amount' => 'nullable|numeric|min:0',
            'orders.*.shipping_cost'    => 'nullable|numeric|min:0',
            'orders.*.notes'            => 'nullable|string',
            'orders.*.cash_account_id'  => 'nullable|exists:cash_accounts,id',
        ]);

        $succeeded = 0;
        $failed    = 0;

        $allowedStatusesBulk = [
            'delivered',
            'returned',
            'return_requested', 'exchange_requested',
            'return_completed', 'exchange_completed',
            'exchanged', 'refunded',
        ];

        DB::beginTransaction();
        try {
            foreach ($validated['orders'] as $data) {
                $order = Order::withoutGlobalScope('active')->with('shipment')->find($data['order_id']);
                if (!$order || !in_array($order->current_status, $allowedStatusesBulk, true)) { $failed++; continue; }
                if (Collection::where('order_id', $order->id)->exists()) { $failed++; continue; }

                $shipment = $order->shipment;
                $expectedShipping = (float) ($order->shipping_cost ?? 0);
                $providerTotalFees = $shipment?->bosta_total_fees !== null ? (float) $shipment->bosta_total_fees : null;
                $netValue = $shipment?->bosta_net_value !== null ? (float) $shipment->bosta_net_value : null;
                $actualShipping = $data['shipping_cost'] ?? $providerTotalFees ?? $expectedShipping;
                $collectedAmount = (isset($data['collected_amount']) && $data['collected_amount'] !== '')
                    ? $data['collected_amount']
                    : ($data['financial_status'] === 'returned' ? 0 : ($netValue !== null ? max(0, $netValue) : $order->remaining_amount));

                $collection = Collection::create([
                    'order_id'           => $order->id,
                    'shipment_id'        => $shipment?->id,
                    'financial_status'   => $data['financial_status'],
                    'source'             => $shipment?->bosta_cashout_id ? 'shipping_cashout' : null,
                    'external_reference' => $shipment?->bosta_cashout_id,
                    'collected_amount'   => $collectedAmount,
                    'gross_cod_amount'   => $shipment?->bosta_cod,
                    'net_collected_amount' => $netValue,
                    'shipping_cost'      => $actualShipping,
                    'shipping_cost_diff' => $actualShipping - $expectedShipping,
                    'provider_total_fees'=> $providerTotalFees,
                    'provider_payload'   => $shipment?->bosta_financial_payload,
                    'reconciled_at'      => $shipment?->bosta_financial_reconciled_at,
                    'notes'              => $data['notes'] ?? null,
                    'approved_by'        => auth()->id(),
                    'approved_at'        => now(),
                    'created_by'         => auth()->id(),
                ]);



                if ($data['financial_status'] === 'collected') {
                    $retailCatId = \App\Modules\Accounting\Models\RevenueCategory::where('name', 'مبيعات التجزئة')->value('id');
                    if (!$retailCatId) {
                        $retailCatId = \App\Modules\Accounting\Models\RevenueCategory::create([
                            'name' => 'مبيعات التجزئة',
                            'color' => '#16a34a',
                            'icon' => 'shopping-cart',
                            'created_by' => auth()->id() ?? \App\Models\User::first()?->id ?? 1,
                        ])->id;
                    }

                    $revenue = Revenue::create([
                        'order_id'        => $order->id,
                        'cash_account_id' => $data['cash_account_id'] ?? null,
                        'category_id'     => $retailCatId,
                        'type'            => 'collection',
                        'amount'          => $collection->collected_amount,
                        'description'     => 'تحصيل الطلب ' . $order->order_number,
                        'collected_at'    => now(),
                        'created_by'      => auth()->id(),
                    ]);
                    $this->ledger->reapplyRevenue($revenue->fresh());
                }

                // Auto-create expense for shipping cost
                if (in_array($data['financial_status'], ['collected', 'returned', 'exchanged'], true) && $actualShipping > 0) {
                    $shippingCatId = \App\Modules\Accounting\Models\ExpenseCategory::where('name', 'شحن وتوصيل')
                        ->orWhere('name', 'مصاريف الشحن')
                        ->value('id');
                    
                    if (!$shippingCatId) {
                        $shippingCatId = \App\Modules\Accounting\Models\ExpenseCategory::create([
                            'name' => 'مصاريف الشحن',
                            'color' => '#dc2626',
                            'icon' => 'truck',
                            'created_by' => auth()->id(),
                        ])->id;
                    }

                    $expenseDesc = match ($data['financial_status']) {
                        'returned'  => 'تكلفة شحن مرتجع الأوردر ',
                        'exchanged' => 'تكلفة شحن استبدال الأوردر ',
                        default     => 'تكلفة شحن وتوصيل الأوردر ',
                    };

                    $subCategory = match ($data['financial_status']) {
                        'returned'  => 'bosta_return_cashout',
                        'exchanged' => 'bosta_exchange_cashout',
                        default     => 'bosta_delivery_cashout',
                    };

                    $expense = \App\Modules\Accounting\Models\Expense::create([
                        'category_id'     => $shippingCatId,
                        'category'        => 'مصاريف الشحن',
                        'sub_category'    => $subCategory,
                        'amount'          => $actualShipping,
                        'description'     => $expenseDesc . $order->order_number . ($shipment?->bosta_cashout_id ? ' (Cashout: ' . $shipment->bosta_cashout_id . ')' : ''),
                        'cash_account_id' => $data['cash_account_id'] ?? null,
                        'expense_date'    => now(),
                        'expense_scope'   => 'business',
                        'reference_type'  => 'collection',
                        'reference_id'    => $collection->id,
                        'created_by'      => auth()->id(),
                    ]);

                    if ($expense->cash_account_id) {
                        $this->ledger->reapplyExpense($expense->fresh());
                    }
                }

                $succeeded++;
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }

        return response()->json([
            'message'   => "تم اعتماد {$succeeded} أوردر بنجاح" . ($failed ? "، {$failed} فشلت" : ''),
            'succeeded' => $succeeded,
            'failed'    => $failed,
        ]);
    }

    /**
     * PUT /accounting/collections/{collection}
     * Edit collected_amount, shipping_cost, notes, cash_account.
     */
    public function update(Request $request, Collection $collection)
    {
        $validated = $request->validate([
            'collected_amount' => 'nullable|numeric|min:0',
            'shipping_cost'    => 'nullable|numeric|min:0',
            'notes'            => 'nullable|string',
            'cash_account_id'  => 'nullable|exists:cash_accounts,id',
        ]);

        DB::beginTransaction();
        try {
            $order = $collection->order;

            $expectedShipping = (float) ($order->shipping_cost ?? 0);
            $actualShipping = array_key_exists('shipping_cost', $validated) && $validated['shipping_cost'] !== null
                ? (float) $validated['shipping_cost']
                : (float) $collection->shipping_cost;

            $collection->update([
                'collected_amount'   => array_key_exists('collected_amount', $validated) && $validated['collected_amount'] !== null
                    ? $validated['collected_amount']
                    : $collection->collected_amount,
                'shipping_cost'      => $actualShipping,
                'shipping_cost_diff' => $actualShipping - $expectedShipping,
                'notes'              => $validated['notes'] ?? $collection->notes,
                'updated_by'         => auth()->id(),
            ]);

            $revenue = Revenue::where('order_id', $collection->order_id)->where('type', 'collection')->first();
            if ($revenue) {
                $revenue->update([
                    'amount'          => $collection->fresh()->collected_amount,
                    'cash_account_id' => array_key_exists('cash_account_id', $validated)
                        ? $validated['cash_account_id']
                        : $revenue->cash_account_id,
                    'description'     => 'تحصيل الطلب ' . $order->order_number,
                ]);
                $this->ledger->reapplyRevenue($revenue->fresh());
            }

            // Update associated expense if exists
            $expense = \App\Modules\Accounting\Models\Expense::where('reference_type', 'collection')
                ->where('reference_id', $collection->id)
                ->first();
            if ($expense) {
                $expense->update([
                    'amount'          => $actualShipping,
                    'cash_account_id' => array_key_exists('cash_account_id', $validated)
                        ? $validated['cash_account_id']
                        : $expense->cash_account_id,
                ]);
                $this->ledger->reapplyExpense($expense->fresh());
            } else if ($actualShipping > 0) {
                // Fail-safe: create if it didn't exist before
                $shippingCatId = \App\Modules\Accounting\Models\ExpenseCategory::where('name', 'شحن وتوصيل')
                    ->orWhere('name', 'مصاريف الشحن')
                    ->value('id');
                
                if (!$shippingCatId) {
                    $shippingCatId = \App\Modules\Accounting\Models\ExpenseCategory::create([
                        'name' => 'مصاريف الشحن',
                        'color' => '#dc2626',
                        'icon' => 'truck',
                        'created_by' => auth()->id(),
                    ])->id;
                }

                $expenseDesc = match ($collection->financial_status) {
                    'returned'  => 'تكلفة شحن مرتجع الأوردر ',
                    'exchanged' => 'تكلفة شحن استبدال الأوردر ',
                    default     => 'تكلفة شحن وتوصيل الأوردر ',
                };

                $subCategory = match ($collection->financial_status) {
                    'returned'  => 'bosta_return_cashout',
                    'exchanged' => 'bosta_exchange_cashout',
                    default     => 'bosta_delivery_cashout',
                };

                $expense = \App\Modules\Accounting\Models\Expense::create([
                    'category_id'     => $shippingCatId,
                    'category'        => 'مصاريف الشحن',
                    'sub_category'    => $subCategory,
                    'amount'          => $actualShipping,
                    'description'     => $expenseDesc . $order->order_number . ($collection->shipment?->bosta_cashout_id ? ' (Cashout: ' . $collection->shipment->bosta_cashout_id . ')' : ''),
                    'cash_account_id' => $validated['cash_account_id'] ?? $collection->cash_account_id ?? null,
                    'expense_date'    => now(),
                    'expense_scope'   => 'business',
                    'reference_type'  => 'collection',
                    'reference_id'    => $collection->id,
                    'created_by'      => auth()->id(),
                ]);

                if ($expense->cash_account_id) {
                    $this->ledger->reapplyExpense($expense->fresh());
                }
            }

            DB::commit();

            return response()->json([
                'message'    => 'تم تحديث التحصيل بنجاح',
                'collection' => new AccountingCollectionRecordResource($collection->load(['order.store', 'order.items.variant.product', 'approver', 'creator'])),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * DELETE /accounting/collections/{collection}
     * Void a collection — restores order to "delivered" and removes the revenue entry.
     */
    public function void(Collection $collection)
    {
        DB::beginTransaction();
        try {
            $order = $collection->order;

            $revenue = Revenue::where('order_id', $collection->order_id)->where('type', 'collection')->first();
            if ($revenue) {
                $this->ledger->reverseByReference('revenue', $revenue->id);
                $revenue->delete();
            }

            // Void associated expense if exists
            $expense = \App\Modules\Accounting\Models\Expense::where('reference_type', 'collection')
                ->where('reference_id', $collection->id)
                ->first();
            if ($expense) {
                $this->ledger->reverseByReference('expense', $expense->id);
                $expense->delete();
            }

            $collection->delete();

            DB::commit();

            return response()->json(['message' => 'تم إلغاء التحصيل — الأوردر عاد إلى حالة "مُسلَّم"']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /** GET /accounting/collections/{collection} */
    public function show(Collection $collection)
    {
        return response()->json(
            (new AccountingCollectionRecordResource(
                $collection->load(['order.store', 'order.items.variant.product', 'approver', 'creator'])
            ))->resolve()
        );
    }
}
