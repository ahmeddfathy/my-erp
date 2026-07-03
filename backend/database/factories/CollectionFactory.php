<?php

namespace Database\Factories;

use App\Modules\Accounting\Models\Collection;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class CollectionFactory extends Factory
{
    protected $model = Collection::class;

    public function definition(): array
    {
        return [
            'order_id'           => Order::factory(),
            'financial_status'   => 'collected',
            'collected_amount'     => 0,
            'shipping_cost'        => 0,
            'shipping_cost_diff'   => 0,
        ];
    }
}
