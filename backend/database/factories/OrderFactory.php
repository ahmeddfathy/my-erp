<?php

namespace Database\Factories;

use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $total    = $this->faker->randomFloat(2, 50, 2000);
        $discount = 0;
        $deposit  = 0;

        return [
            'order_number'     => 'ORD-' . strtoupper(Str::random(8)),
            'source'           => 'manual',
            'current_status'   => $this->faker->randomElement(['new', 'confirmed', 'delivered']),
            'customer_name'    => $this->faker->name(),
            'customer_phone'   => '010' . $this->faker->numerify('########'),
            'customer_address' => $this->faker->address(),
            'governorate'      => $this->faker->randomElement(['القاهرة', 'الإسكندرية', 'الجيزة']),
            'total_amount'     => $total,
            'discount_amount'  => $discount,
            'deposit_amount'   => $deposit,
            'remaining_amount' => $total - $discount - $deposit,
        ];
    }

    public function delivered(): static
    {
        return $this->state(['current_status' => 'delivered']);
    }

    public function confirmed(): static
    {
        return $this->state(['current_status' => 'confirmed']);
    }

    public function asNew(): static
    {
        return $this->state(['current_status' => 'new']);
    }
}
