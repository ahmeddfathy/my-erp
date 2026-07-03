<?php

namespace App\Modules\HR\Services;

use App\Modules\HR\Models\Employee;
use App\Modules\HR\Models\PayrollEntry;
use App\Modules\HR\Models\PayrollPeriod;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\ExpenseCategory;
use Illuminate\Support\Facades\DB;

class PayrollCalculationService
{
    /**
     * Auto-calculate payroll entries for all active employees in a given period.
     *
     * PHASE 2 FIX: Added guard against re-calculating a finalized period.
     */
    public function calculateForPeriod(PayrollPeriod $period): void
    {
        // Prevent recalculation of finalized/paid periods
        if (in_array($period->status, ['finalized', 'paid'])) {
            throw new \RuntimeException(
                "لا يمكن إعادة حساب الرواتب لفترة في حالة: {$period->status}"
            );
        }

        $employees = Employee::active()->get();

        foreach ($employees as $employee) {
            $this->calculateForEmployee($period, $employee);
        }

        // Recalculate total
        $period->update([
            'total_amount' => $period->entries()->sum('net_salary'),
            'status'       => 'calculated',
        ]);
    }

    /**
     * Calculate payroll for a single employee.
     */
    public function calculateForEmployee(PayrollPeriod $period, Employee $employee): PayrollEntry
    {
        return DB::transaction(function () use ($period, $employee) {
            $baseSalary  = $employee->base_salary;
            $workingDays = 30;
            $dailyRate   = round($baseSalary / $workingDays, 2);

            // Check if entry already exists
            $entry = PayrollEntry::firstOrNew([
                'payroll_period_id' => $period->id,
                'employee_id'       => $employee->id,
            ]);

            $bonus           = $entry->exists ? $entry->bonus : 0;
            $otherDeductions = $entry->exists ? $entry->other_deductions : 0;
            $absentDays      = $entry->exists ? $entry->absent_days : 0;

            // Calculate deduction based on absent days (manual entry)
            $deductionAmount = round($dailyRate * $absentDays, 2);

            $netSalary = $baseSalary - $deductionAmount + $bonus - $otherDeductions;

            $entry->fill([
                'base_salary'       => $baseSalary,
                'working_days'      => $workingDays,
                'daily_rate'        => $dailyRate,
                'absent_days'       => $absentDays,
                'deduction_amount'  => $deductionAmount,
                'bonus'             => $bonus,
                'other_deductions'  => $otherDeductions,
                'net_salary'        => max(0, $netSalary),
            ]);

            $entry->save();

            return $entry;
        });
    }

    /**
     * Mark period as paid and create expense records.
     */
    public function markAsPaid(PayrollPeriod $period): void
    {
        // Find or create "رواتب" expense category
        $salaryCategory = ExpenseCategory::firstOrCreate(
            ['name' => 'رواتب'],
            ['color' => '#0284c7', 'icon' => 'users', 'is_active' => true, 'created_by' => auth()->id()]
        );

        foreach ($period->entries as $entry) {
            if ($entry->is_paid) continue;

            // Mark entry as paid
            $entry->update([
                'is_paid' => true,
                'paid_at' => now(),
            ]);

            // Create expense record
            Expense::create([
                'category_id'    => $salaryCategory->id,
                'category'       => 'رواتب',
                'sub_category'   => $entry->employee->name ?? null,
                'amount'         => $entry->net_salary,
                'description'    => "راتب {$entry->employee->name} — {$period->label}",
                'reference_type' => 'payroll_entry',
                'reference_id'   => $entry->id,
                'expense_date'   => now(),
                'created_by'     => auth()->id(),
            ]);
        }

        $period->update([
            'status'       => 'paid',
            'total_amount' => $period->entries()->sum('net_salary'),
        ]);
    }
}

