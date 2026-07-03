<?php

namespace App\Modules\Accounting\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExpenseRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'category_id'  => 'sometimes|nullable|exists:expense_categories,id',
            'category'     => 'sometimes|nullable|string|max:100',
            'sub_category' => 'nullable|string|max:100',
            'amount'       => 'sometimes|numeric|min:0',
            'description'  => 'sometimes|string|max:500',
            'store_id'     => 'nullable|exists:stores,id',
            'cash_account_id'     => 'sometimes|nullable|exists:cash_accounts,id',
            'expense_date' => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => 'المبلغ يجب أن يكون 0 أو أكثر.',
        ];
    }
}
