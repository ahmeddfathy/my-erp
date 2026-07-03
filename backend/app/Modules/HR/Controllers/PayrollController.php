<?php

namespace App\Modules\HR\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\HR\Models\PayrollPeriod;
use App\Modules\HR\Models\PayrollEntry;
use App\Modules\HR\Services\PayrollCalculationService;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    protected PayrollCalculationService $calculator;

    public function __construct(PayrollCalculationService $calculator)
    {
        $this->calculator = $calculator;
    }

    /** GET /hr/payroll — list all periods */
    public function index()
    {
        $periods = PayrollPeriod::with('creator')
            ->withCount('entries')
            ->latest('year')->latest('month')
            ->get()
            ->map(function ($p) {
                $p->label = $p->label;
                return $p;
            });

        return response()->json($periods);
    }

    /** POST /hr/payroll — create new payroll period */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year'  => 'required|integer|min:2020|max:2050',
            'notes' => 'nullable|string',
        ]);

        // Check if already exists
        if (PayrollPeriod::where('month', $validated['month'])->where('year', $validated['year'])->exists()) {
            return response()->json(['message' => 'فترة التقبيض لهذا الشهر موجودة بالفعل'], 422);
        }

        $period = PayrollPeriod::create(array_merge($validated, [
            'created_by' => auth()->id(),
        ]));

        // Auto-calculate entries
        $this->calculator->calculateForPeriod($period);

        return response()->json([
            'message' => 'تم إنشاء فترة التقبيض وحساب الرواتب تلقائياً',
            'period'  => $period->load('entries.employee'),
        ], 201);
    }

    /** GET /hr/payroll/{period} — show period with entries */
    public function show(PayrollPeriod $period)
    {
        return response()->json(
            $period->load('entries.employee', 'creator')
        );
    }

    /** POST /hr/payroll/{period}/calculate — recalculate all entries */
    public function calculate(PayrollPeriod $period)
    {
        if ($period->status === 'paid') {
            return response()->json(['message' => 'لا يمكن إعادة الحساب — الرواتب تم دفعها بالفعل'], 422);
        }

        $this->calculator->calculateForPeriod($period);

        return response()->json([
            'message' => 'تم إعادة حساب الرواتب بنجاح',
            'period'  => $period->fresh()->load('entries.employee'),
        ]);
    }

    /** PUT /hr/payroll/{period}/finalize — lock the period */
    public function finalize(PayrollPeriod $period)
    {
        $period->update([
            'status'       => 'finalized',
            'finalized_by' => auth()->id(),
            'finalized_at' => now(),
            'total_amount' => $period->entries()->sum('net_salary'),
        ]);

        return response()->json([
            'message' => 'تم اعتماد فترة التقبيض',
            'period'  => $period,
        ]);
    }

    /** POST /hr/payroll/{period}/pay — mark paid & create expenses */
    public function pay(PayrollPeriod $period)
    {
        if ($period->status === 'paid') {
            return response()->json(['message' => 'تم الدفع مسبقاً'], 422);
        }

        $this->calculator->markAsPaid($period);

        return response()->json([
            'message' => 'تم تسجيل الدفع وإنشاء المصاريف تلقائياً في نظام المحاسبة',
            'period'  => $period->fresh()->load('entries.employee'),
        ]);
    }

    /** PUT /hr/payroll-entries/{entry} — update individual entry */
    public function updateEntry(Request $request, PayrollEntry $entry)
    {
        if ($entry->is_paid) {
            return response()->json(['message' => 'لا يمكن تعديل راتب تم دفعه'], 422);
        }

        $validated = $request->validate([
            'bonus'                => 'nullable|numeric|min:0',
            'other_deductions'     => 'nullable|numeric|min:0',
            'other_deductions_note'=> 'nullable|string|max:200',
            'absent_days'          => 'nullable|integer|min:0',
            'notes'                => 'nullable|string|max:500',
        ]);

        $entry->fill($validated);

        // Recalculate net based on absent days only
        $deduction = $entry->daily_rate * ($validated['absent_days'] ?? $entry->absent_days);
        $entry->deduction_amount = round($deduction, 2);
        $entry->net_salary = max(0, $entry->base_salary - $entry->deduction_amount + ($entry->bonus ?? 0) - ($entry->other_deductions ?? 0));

        $entry->save();

        // Update period total
        $entry->period->update([
            'total_amount' => $entry->period->entries()->sum('net_salary'),
        ]);

        return response()->json([
            'message' => 'تم تحديث بيانات الراتب',
            'entry'   => $entry->load('employee'),
        ]);
    }
}
