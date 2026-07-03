<?php

namespace App\Modules\Accounting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\CashAccount;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Revenue;
use App\Modules\Accounting\Services\CashAccountLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CashAccountController extends Controller
{
    public function __construct(
        protected CashAccountLedgerService $ledger,
    ) {}

    /** GET /accounting/cash-accounts */
    public function index()
    {
        if (! Schema::hasTable('cash_accounts')) {
            return response()->json([]);
        }

        $accounts = CashAccount::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json($accounts);
    }

    /** POST /accounting/cash-accounts — تعريف المحافظ: مسؤولية الأدمن فقط */
    public function store(Request $request)
    {
        abort_unless($request->user()?->hasRole('admin'), 403, 'تعريف المحافظ متاح للمسؤول فقط.');

        $validated = $request->validate([
            'name'                 => 'required|string|max:120',
            'account_type'         => 'required|in:cash,bank,e_wallet,other',
            'institution'          => 'nullable|string|max:120',
            'account_identifier'   => 'nullable|string|max:80',
            'bank_account_number'  => 'nullable|string|max:40',
            'iban'                 => 'nullable|string|max:34',
            'branch'               => 'nullable|string|max:120',
            'notes'                => 'nullable|string',
            'sort_order'           => 'nullable|integer|min:0',
            'opening_balance'      => 'nullable|numeric|min:0',
        ]);

        $opening = round((float) ($validated['opening_balance'] ?? 0), 2);

        $account = CashAccount::create([
            'name'                => $validated['name'],
            'account_type'        => $validated['account_type'],
            'institution'         => $validated['institution'] ?? null,
            'account_identifier'  => $validated['account_identifier'] ?? null,
            'bank_account_number' => $validated['bank_account_number'] ?? null,
            'iban'                => $validated['iban'] ?? null,
            'branch'              => $validated['branch'] ?? null,
            'notes'               => $validated['notes'] ?? null,
            'sort_order'          => $validated['sort_order'] ?? 0,
            'current_balance'     => 0,
            'is_active'           => true,
            'created_by'          => auth()->id(),
        ]);

        if ($opening > 0) {
            $this->ledger->recordInbound(
                (int) $account->id,
                $opening,
                'opening_balance',
                (int) $account->id,
                'رصيد افتتاحي'
            );
        }

        return response()->json([
            'message' => 'Cash account created',
            'account' => $account->fresh(),
        ], 201);
    }

    /** PUT /accounting/cash-accounts/{cashAccount} */
    public function update(Request $request, CashAccount $cashAccount)
    {
        abort_unless($request->user()?->hasRole('admin'), 403, 'تعديل بيانات المحافظ متاح للمسؤول فقط.');

        $validated = $request->validate([
            'name'                 => 'sometimes|string|max:120',
            'account_type'         => 'sometimes|in:cash,bank,e_wallet,other',
            'institution'          => 'nullable|string|max:120',
            'account_identifier'   => 'nullable|string|max:80',
            'bank_account_number'  => 'nullable|string|max:40',
            'iban'                 => 'nullable|string|max:34',
            'branch'               => 'nullable|string|max:120',
            'notes'                => 'nullable|string',
            'sort_order'           => 'nullable|integer|min:0',
            'is_active'            => 'sometimes|boolean',
        ]);

        $cashAccount->update($validated);

        return response()->json([
            'message' => 'Cash account updated',
            'account' => $cashAccount->fresh(),
        ]);
    }

    /** GET /accounting/cash-accounts/{cashAccount}/transactions — optional date_from/date_to (no pagination; cap 15k rows) */
    public function transactions(Request $request, CashAccount $cashAccount)
    {
        if (! Schema::hasTable('cash_account_transactions')) {
            return response()->json([]);
        }

        $query = $cashAccount->transactions()->with('creator:id,name')->orderByDesc('id');

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $rows = $query->limit(15000)->get();

        return response()->json($this->presentLedgerRows($rows));
    }

    /**
     * @param  Collection<int, \App\Modules\Accounting\Models\CashAccountTransaction>  $rows
     * @return list<array<string, mixed>>
     */
    private function presentLedgerRows(Collection $rows): array
    {
        $byType = $rows->groupBy('reference_type');

        $expenseModels = Expense::query()
            ->with(['expenseCategory:id,name'])
            ->whereIn('id', $byType->get('expense', collect())->pluck('reference_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        $revenueModels = Revenue::query()
            ->whereIn('id', $byType->get('revenue', collect())->pluck('reference_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        return $rows->map(function ($row) use ($expenseModels, $revenueModels) {
            $out = $row->toArray();
            $out['reference_summary'] = null;
            $out['link_url'] = null;

            $type = $row->reference_type;
            $rid = $row->reference_id;

            if ($type === 'expense' && $rid && isset($expenseModels[$rid])) {
                $e = $expenseModels[$rid];
                $cat = $e->expenseCategory?->name ?? $e->category ?? 'مصروف';
                $desc = Str::limit((string) ($e->description ?? ''), 55);
                $out['reference_summary'] = $desc !== '' ? "{$cat} — {$desc}" : $cat;
                $out['link_url'] = '/accounting/expenses';
            } elseif ($type === 'revenue' && $rid && isset($revenueModels[$rid])) {
                $r = $revenueModels[$rid];
                $out['reference_summary'] = 'إيراد (' . ($r->type ?? '') . ')';
                $out['link_url'] = $r->order_id
                    ? '/orders/' . (int) $r->order_id
                    : '/accounting';
            } elseif ($type === 'opening_balance') {
                $out['reference_summary'] = $row->notes ?: 'رصيد افتتاحي';
            } elseif ($type === 'adjustment') {
                $out['reference_summary'] = $row->notes ?: 'تسوية يدوية';
            } else {
                $out['reference_summary'] = $type . ($rid ? ' #' . $rid : '');
            }

            return $out;
        })->values()->all();
    }

    /** POST /accounting/cash-accounts/{cashAccount}/adjust — يدوي */
    public function adjust(Request $request, CashAccount $cashAccount)
    {
        abort_unless($request->user()?->hasRole('admin'), 403, 'التسوية اليدوية على المحافظ متاحة للمسؤول فقط.');

        $validated = $request->validate([
            'amount'        => 'required|numeric|min:0.01',
            'direction'     => 'required|in:in,out',
            'notes'         => 'nullable|string|max:500',
        ]);

        $amt = round((float) $validated['amount'], 2);
        if ($validated['direction'] === 'in') {
            $this->ledger->recordInbound((int) $cashAccount->id, $amt, 'adjustment', null, $validated['notes'] ?? null);
        } else {
            $this->ledger->recordOutbound((int) $cashAccount->id, $amt, 'adjustment', null, $validated['notes'] ?? null);
        }

        return response()->json([
            'message' => 'Adjustment recorded',
            'account' => $cashAccount->fresh(),
        ], 201);
    }
}
