<?php

namespace App\Modules\Accounting\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'category_id'    => 'nullable|exists:expense_categories,id',
            'category'       => 'nullable|string|max:100',
            'sub_category'   => 'nullable|string|max:100',
            'amount'         => 'required|numeric|min:0',
            'description'    => 'required|string|max:500',
            'store_id'       => 'nullable|exists:stores,id',
            'reference_type' => 'nullable|string|max:100',
            'reference_id'   => 'nullable|integer',
            'cash_account_id'     => 'nullable|exists:cash_accounts,id',
            'expense_date'   => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required'      => 'المبلغ مطلوب.',
            'amount.min'           => 'المبلغ يجب أن يكون 0 أو أكثر.',
            'description.required' => 'وصف المصروف مطلوب.',
        ];
    }
}
