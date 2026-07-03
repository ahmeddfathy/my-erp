<?php

namespace App\Modules\HR\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\HR\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index()
    {
        return response()->json(
            Department::withCount('employees')->orderBy('name')->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:departments,name',
        ]);

        $dept = Department::create([
            ...$validated,
            'created_by' => auth()->id(),
        ]);

        return response()->json($dept, 201);
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name'      => 'sometimes|string|max:100|unique:departments,name,' . $department->id,
            'is_active' => 'sometimes|boolean',
        ]);

        $department->update($validated);
        return response()->json($department);
    }

    public function destroy(Department $department)
    {
        if ($department->employees()->count() > 0) {
            return response()->json(['message' => 'لا يمكن حذف قسم مرتبط بموظفين'], 422);
        }
        $department->delete();
        return response()->json(['message' => 'تم الحذف']);
    }
}
