<?php

namespace App\Modules\Shipping\Requests;

use App\Modules\Shipping\Services\BostaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $pt = $this->input('bosta_package_type');
        if ($pt !== null && $pt !== '') {
            $clean = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', trim((string) $pt));
            if ($clean !== '') {
                $this->merge(['bosta_package_type' => $clean]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'order_id'             => 'required|exists:orders,id',
            'type'                 => 'required|in:manual,integrated',
            'shipping_company_id'  => 'nullable|exists:shipping_companies,id',
            'notes'                => 'nullable|string|max:1000',
            'waybill_number'        => 'nullable|string|max:100',
            'external_waybill'      => 'nullable|string|max:100',
            'provider_tracking_number' => 'nullable|string|max:100',
            'provider_name'         => 'nullable|string|max:50',
            'bosta_package_type'   => ['nullable', 'string', Rule::in(BostaService::PACKAGE_TYPES)],
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required' => 'يجب اختيار الطلب.',
            'order_id.exists'   => 'الطلب المحدد غير موجود.',
            'type.required'     => 'نوع الشحن مطلوب.',
            'type.in'           => 'نوع الشحن يجب أن يكون manual أو integrated.',
            'shipping_company_id.required_if' => 'اختر شركة الشحن عند اختيار شحن مدمج (بوسطة).',
        ];
    }
}
