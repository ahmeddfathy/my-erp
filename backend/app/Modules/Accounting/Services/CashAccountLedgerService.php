<?php

namespace App\Modules\Accounting\Services;

use App\Modules\Accounting\Models\CashAccount;
use App\Modules\Accounting\Models\CashAccountTransaction;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Revenue;
use Illuminate\Support\Facades\DB;

/**
 * Tracks cash-account balances from revenues (in) and expenses (out).
 */
class CashAccountLedgerService
{
    public function recordInbound(int $cashAccountId, float $amount, string $referenceType, ?int $referenceId = null, ?string $notes = null): void
    {
        if ($amount <= 0 || $cashAccountId <= 0) {
            return;
        }

        DB::transaction(function () use ($cashAccountId, $amount, $referenceType, $referenceId, $notes) {
            /** @var CashAccount $account */
            $account = CashAccount::whereKey($cashAccountId)->lockForUpdate()->firstOrFail();
            $newBal = round((float) $account->current_balance + $amount, 2);
            $account->update(['current_balance' => $newBal]);

            CashAccountTransaction::create([
                'cash_account_id' => $cashAccountId,
                'direction'       => 'in',
                'amount'          => round($amount, 2),
                'balance_after'   => $newBal,
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
                'notes'           => $notes,
                'created_by'      => auth()->id(),
            ]);
        });
    }

    public function recordOutbound(int $cashAccountId, float $amount, string $referenceType, ?int $referenceId = null, ?string $notes = null): void
    {
        if ($amount <= 0 || $cashAccountId <= 0) {
            return;
        }

        DB::transaction(function () use ($cashAccountId, $amount, $referenceType, $referenceId, $notes) {
            /** @var CashAccount $account */
            $account = CashAccount::whereKey($cashAccountId)->lockForUpdate()->firstOrFail();
            $newBal = round((float) $account->current_balance - $amount, 2);
            $account->update(['current_balance' => $newBal]);

            CashAccountTransaction::create([
                'cash_account_id' => $cashAccountId,
                'direction'       => 'out',
                'amount'          => round($amount, 2),
                'balance_after'   => $newBal,
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
                'notes'           => $notes,
                'created_by'      => auth()->id(),
            ]);
        });
    }

    /**
     * Undo ledger rows for a reference (e.g. delete expense).
     */
    public function reverseByReference(string $referenceType, int $referenceId): void
    {
        $rows = CashAccountTransaction::where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            DB::transaction(function () use ($row) {
                $account = CashAccount::whereKey($row->cash_account_id)->lockForUpdate()->first();
                if (! $account) {
                    return;
                }
                $amt = (float) $row->amount;
                if ($row->direction === 'in') {
                    $newBal = round((float) $account->current_balance - $amt, 2);
                } else {
                    $newBal = round((float) $account->current_balance + $amt, 2);
                }
                $account->update(['current_balance' => $newBal]);
                $row->delete();
            });
        }
    }

    public function reapplyRevenue(Revenue $r): void
    {
        $this->reverseByReference('revenue', (int) $r->id);
        if ($r->cash_account_id && (float) $r->amount > 0) {
            $this->recordInbound((int) $r->cash_account_id, (float) $r->amount, 'revenue', (int) $r->id);
        }
    }

    public function reapplyExpense(Expense $e): void
    {
        $this->reverseByReference('expense', (int) $e->id);
        if ($e->cash_account_id && (float) $e->amount > 0) {
            $this->recordOutbound((int) $e->cash_account_id, (float) $e->amount, 'expense', (int) $e->id);
        }
    }
}
