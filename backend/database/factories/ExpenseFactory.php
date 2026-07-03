<?php

namespace Database\Factories;

use App\Modules\Accounting\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        return [
            'category'      => 'operations',
            'amount'        => fake()->randomFloat(2, 10, 500),
            'description'   => fake()->sentence(),
            'expense_date'  => now()->toDateString(),
            'expense_scope' => 'business',
        ];
    }
}
