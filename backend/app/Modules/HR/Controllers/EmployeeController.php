<?php

namespace App\Modules\HR\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\HR\Models\Employee;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $query = Employee::with('creator:id,name')->latest();

        if ($request->boolean('active_only')) {
            $query->active();
        }
        if ($request->search) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('position', 'like', "%{$s}%")
                  ->orWhere('department', 'like', "%{$s}%");
            });
        }

        return response()->json($query->paginate($request->per_page ?? 50));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'phone'       => 'nullable|string|max:20',
            'position'    => 'nullable|string|max:100',
            'department'  => 'nullable|string|max:100',
            'base_salary' => 'required|numeric|min:0',
            'hire_date'   => 'nullable|date',
            'is_active'   => 'boolean',
            'notes'       => 'nullable|string|max:500',
        ]);

        $employee = Employee::create(array_merge($validated, [
            'created_by' => auth()->id(),
        ]));

        return response()->json([
            'message'  => 'تم إضافة الموظف بنجاح',
            'employee' => $employee,
        ], 201);
    }

    public function show(Employee $employee)
    {
        return response()->json(
            $employee->load('creator', 'leaves')
        );
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'name'        => 'sometimes|required|string|max:100',
            'phone'       => 'nullable|string|max:20',
            'position'    => 'nullable|string|max:100',
            'department'  => 'nullable|string|max:100',
            'base_salary' => 'sometimes|numeric|min:0',
            'hire_date'   => 'nullable|date',
            'is_active'   => 'boolean',
            'notes'       => 'nullable|string|max:500',
        ]);

        $employee->update($validated);

        return response()->json([
            'message'  => 'تم تحديث بيانات الموظف',
            'employee' => $employee,
        ]);
    }

    public function destroy(Employee $employee)
    {
        // Soft-deactivate if has payroll entries
        if ($employee->payrollEntries()->exists()) {
            $employee->update(['is_active' => false]);
            return response()->json(['message' => 'تم إيقاف الموظف (لديه سجلات رواتب سابقة)']);
        }

        $employee->delete();
        return response()->json(['message' => 'تم حذف الموظف']);
    }
}
