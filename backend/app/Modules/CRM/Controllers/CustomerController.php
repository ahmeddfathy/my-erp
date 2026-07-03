<?php

namespace App\Modules\CRM\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CRM\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query()->with(['orders' => function($q) {
            $q->latest()->limit(5)->select('id', 'customer_id', 'current_status', 'total_amount', 'created_at');
        }])->withCount([
            'orders as total_orders',
            'orders as delivered_orders_count' => fn($q) => $q->where('current_status', 'delivered'),
            'orders as returned_orders_count'  => fn($q) => $q->where('current_status', 'returned'),
        ]);

        // Search filter
        if ($request->has('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('phone_number', 'like', "%{$s}%")
                  ->orWhere('secondary_phone', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%");
            });
        }

        // Blacklist filter
        if ($request->boolean('blacklisted')) {
            $query->where('is_blacklisted', true);
        }

        // Governorate filter
        if ($request->has('governorate')) {
            $query->where('governorate', $request->governorate);
        }

        // Follow-up status filter
        if ($request->has('follow_up_status')) {
            $query->where('follow_up_status', $request->follow_up_status);
        }

        // Last contact date filter (متى آخر مرة تواصلنا معاه)
        if ($request->has('last_contact_from')) {
            $query->whereHas('followUps', function($q) use ($request) {
                $q->where('completed_date', '>=', $request->last_contact_from);
                if ($request->has('last_contact_to')) {
                    $q->where('completed_date', '<=', $request->last_contact_to);
                }
            });
        }

        // Last order date filter (تاريخ آخر طلب)
        if ($request->has('last_order_from')) {
            $query->where('last_order_date', '>=', $request->last_order_from);
        }
        if ($request->has('last_order_to')) {
            $query->where('last_order_date', '<=', $request->last_order_to);
        }

        // Orders count filter (عدد الطلبات)
        if ($request->has('min_orders')) {
            $query->where('orders_count', '>=', $request->min_orders);
        }
        if ($request->has('max_orders')) {
            $query->where('orders_count', '<=', $request->max_orders);
        }

        // Delivered orders filter (الطلبات المستلمة)
        if ($request->has('min_delivered_orders')) {
            $query->whereHas('orders', function($q) use ($request) {
                $q->where('current_status', 'delivered');
            }, '>=', $request->min_delivered_orders);
        }

        // Confirmed orders filter (الطلبات المؤكدة)
        if ($request->has('has_confirmed_orders')) {
            if ($request->boolean('has_confirmed_orders')) {
                $query->whereHas('orders', function($q) {
                    $q->where('current_status', 'confirmed');
                });
            }
        }

        // Returned orders filter (الطلبات المرتجعة)
        if ($request->has('has_returned_orders')) {
            if ($request->boolean('has_returned_orders')) {
                $query->whereHas('orders', function($q) {
                    $q->where('current_status', 'returned');
                });
            }
        }

        // Time filtering (فترة التسجيل)
        $period = $request->get('period', 'all');
        if ($period === 'this_month') {
            $query->whereMonth('created_at', now()->month)
                  ->whereYear('created_at', now()->year);
        } elseif ($period === 'last_month') {
            $query->whereMonth('created_at', now()->subMonth()->month)
                  ->whereYear('created_at', now()->subMonth()->year);
        } elseif ($period === 'last_3_months') {
            $query->where('created_at', '>=', now()->subMonths(3));
        } elseif ($period === 'last_6_months') {
            $query->where('created_at', '>=', now()->subMonths(6));
        } elseif ($period === 'custom' && $request->has('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
            if ($request->has('date_to')) {
                $query->where('created_at', '<=', $request->date_to);
            }
        }

        // No contact for X days filter (لم يتم التواصل معهم منذ X يوم)
        if ($request->has('no_contact_days')) {
            $days = (int) $request->no_contact_days;
            $query->whereDoesntHave('followUps', function($q) use ($days) {
                $q->where('completed_date', '>=', now()->subDays($days));
            });
        }

        // Sorting
        $sortBy = $request->get('sort', 'created_at');
        $sortDir = $request->get('dir', 'desc');
        
        $allowedSorts = ['created_at', 'name', 'total_orders', 'total_spent', 'last_order_date'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->latest();
        }

        $customers = $query->paginate($request->get('per_page', 20));

        // withCount already added these as attributes — no extra queries needed
        $customers->getCollection()->transform(function ($customer) {
            return $customer;
        });

        return response()->json($customers);
    }

    public function show(Customer $customer)
    {
        $customer->load([
            'orders' => fn($q) => $q->latest()->limit(50),
            'orders.items.variant.product',
            'orders.store',
        ]);

        return response()->json($customer);
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'name'             => 'sometimes|string|max:255',
            'secondary_phone'  => 'nullable|string|max:20',
            'email'            => 'nullable|email|max:255',
            'address'          => 'nullable|string',
            'governorate'      => 'nullable|string',
            'region'           => 'nullable|string',
            'is_blacklisted'   => 'sometimes|boolean',
            'blacklist_reason' => 'nullable|string|max:255',
            'notes'            => 'nullable|string',
        ]);

        $customer->update($validated);
        return response()->json($customer);
    }

    public function findByPhone(Request $request)
    {
        $request->validate(['phone' => 'required|string']);

        $customer = Customer::where('phone_number', $request->phone)
            ->orWhere('secondary_phone', $request->phone)
            ->first();

        if (!$customer) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found'    => true,
            'customer' => $customer,
        ]);
    }

    public function stats()
    {
        $unsyncedCount = \App\Modules\OrdersOperations\Models\Order::whereNull('customer_id')
            ->whereNotNull('customer_phone')
            ->count();

        return response()->json([
            'total'           => Customer::count(),
            'blacklisted'     => Customer::where('is_blacklisted', true)->count(),
            'with_returns'    => Customer::where('total_returned', '>', 0)->count(),
            'unsynced_orders' => $unsyncedCount,
            'top_spenders'    => Customer::orderByDesc('total_spent')->limit(10)->get(['id', 'name', 'phone_number', 'total_orders', 'total_spent', 'total_returned']),
        ]);
    }

    /**
     * Get customer detailed statistics with orders breakdown.
     *
     * PHASE 3 FIX: Replaced loading all orders into memory with targeted DB aggregations.
     * Before: $customer->orders()->get() → loads all orders, then filters in PHP
     * After:  Separate targeted queries per metric
     */
    public function detailedStats(Customer $customer)
    {
        // Single aggregated query for order status counts + financial totals
        $orderAgg = DB::table('orders')
            ->where('customer_id', $customer->id)
            ->selectRaw('
                COUNT(*) as total_orders,
                SUM(CASE WHEN current_status = "delivered"  THEN 1 ELSE 0 END) as delivered_orders,
                SUM(CASE WHEN current_status = "confirmed"  THEN 1 ELSE 0 END) as confirmed_orders,
                SUM(CASE WHEN current_status = "pending"    THEN 1 ELSE 0 END) as pending_orders,
                SUM(CASE WHEN current_status = "cancelled"  THEN 1 ELSE 0 END) as cancelled_orders,
                SUM(CASE WHEN current_status = "returned"   THEN 1 ELSE 0 END) as returned_orders,
                SUM(CASE WHEN current_status = "shipped"    THEN 1 ELSE 0 END) as shipped_orders,
                SUM(CASE WHEN current_status = "delivered"  THEN total_amount ELSE 0 END) as delivered_value,
                SUM(CASE WHEN current_status IN ("pending","confirmed","preparing") THEN total_amount ELSE 0 END) as pending_value,
                AVG(total_amount) as avg_order_value
            ')
            ->first();

        $recentOrders = DB::table('orders')
            ->where('customer_id', $customer->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['id', 'order_number', 'current_status', 'total_amount', 'created_at']);

        $lastContact = DB::table('customer_followups')
            ->where('customer_id', $customer->id)
            ->whereNotNull('completed_date')
            ->orderByDesc('completed_date')
            ->value('completed_date');

        $followupCounts = DB::table('customer_followups')
            ->where('customer_id', $customer->id)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending')
            ->first();

        $stats = [
            'customer_info' => [
                'id'          => $customer->id,
                'name'        => $customer->name,
                'phone_number'=> $customer->phone_number,
                'email'       => $customer->email,
                'governorate' => $customer->governorate,
                'created_at'  => $customer->created_at,
            ],
            'orders_summary' => [
                'total_orders'    => (int) ($orderAgg->total_orders ?? 0),
                'delivered_orders'=> (int) ($orderAgg->delivered_orders ?? 0),
                'confirmed_orders'=> (int) ($orderAgg->confirmed_orders ?? 0),
                'pending_orders'  => (int) ($orderAgg->pending_orders ?? 0),
                'cancelled_orders'=> (int) ($orderAgg->cancelled_orders ?? 0),
                'returned_orders' => (int) ($orderAgg->returned_orders ?? 0),
                'shipped_orders'  => (int) ($orderAgg->shipped_orders ?? 0),
            ],
            'financial_summary' => [
                'total_purchases'       => $customer->total_purchases ?? 0,
                'total_delivered_value' => round((float) ($orderAgg->delivered_value ?? 0), 2),
                'total_pending_value'   => round((float) ($orderAgg->pending_value ?? 0), 2),
                'average_order_value'   => round((float) ($orderAgg->avg_order_value ?? 0), 2),
            ],
            'engagement' => [
                'last_order_date'   => $customer->last_order_date,
                'last_contact_date' => $lastContact,
                'total_followups'   => (int) ($followupCounts->total ?? 0),
                'pending_followups' => (int) ($followupCounts->pending ?? 0),
            ],
            'recent_orders' => $recentOrders,
        ];

        return response()->json($stats);
    }

    /**
     * PHASE 3 FIX: Wrapped in a single transaction, fixed race condition on customer stats,
     * and added chunking to avoid memory exhaustion on large datasets.
     */
    public function syncLegacyOrders()
    {
        $total = \App\Modules\OrdersOperations\Models\Order::whereNull('customer_id')
            ->whereNotNull('customer_phone')
            ->count();

        if ($total === 0) {
            return response()->json(['message' => 'لا توجد طلبات قديمة تحتاج إلى مزامنة.']);
        }

        $syncedCount = 0;

        // PHASE 3 FIX: Process in chunks to avoid memory exhaustion
        \App\Modules\OrdersOperations\Models\Order::whereNull('customer_id')
            ->whereNotNull('customer_phone')
            ->chunkById(100, function ($orders) use (&$syncedCount) {
                DB::transaction(function () use ($orders, &$syncedCount) {
                    foreach ($orders as $order) {
                        $customer = Customer::firstOrCreate(
                            ['phone_number' => $order->customer_phone],
                            [
                                'name'        => $order->customer_name ?: 'بدون اسم',
                                'governorate' => $order->governorate,
                                'address'     => $order->customer_address,
                            ]
                        );

                        $order->update(['customer_id' => $customer->id]);

                        // PHASE 3 FIX: Use atomic increments instead of load-modify-save
                        $customer->increment('total_orders');

                        if (! in_array($order->current_status, ['cancelled', 'returned'])) {
                            $customer->increment('total_spent', $order->total_amount);
                        }
                        if ($order->current_status === 'returned') {
                            $customer->increment('total_returned');
                        }

                        $syncedCount++;
                    }
                });
            });

        return response()->json([
            'message' => "تمت المزامنة وتحديث أو إنشاء {$syncedCount} طلب للعملاء بنجاح.",
        ]);
    }
}
