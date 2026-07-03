<?php

namespace App\Modules\Shipping\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Shipping\Models\ShippingCompany;
use Illuminate\Http\Request;

class ShippingCompanyController extends Controller
{
    public function index()
    {
        return response()->json(ShippingCompany::get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
        ]);

        $company = ShippingCompany::create([
            'name'       => $validated['name'],
            'phone'      => $validated['phone'] ?? null,
            'is_active'  => true,
            'created_by' => auth()->id(),
        ]);

        return response()->json(['message' => 'تم إنشاء شركة الشحن', 'company' => $company], 201);
    }

    public function show(ShippingCompany $shippingCompany)
    {
        return response()->json($shippingCompany);
    }

    public function update(Request $request, ShippingCompany $shippingCompany)
    {
        $validated = $request->validate([
            'name'      => 'sometimes|string|max:255',
            'phone'     => 'nullable|string|max:20',
            'is_active' => 'sometimes|boolean',
        ]);

        $shippingCompany->update(array_merge($validated, ['updated_by' => auth()->id()]));
        return response()->json(['message' => 'تم التحديث', 'company' => $shippingCompany]);
    }

    public function destroy(ShippingCompany $shippingCompany)
    {
        $shippingCompany->delete();
        return response()->json(['message' => 'تم حذف شركة الشحن']);
    }
}
