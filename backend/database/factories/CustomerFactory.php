<?php

namespace Database\Factories;

use App\Modules\CRM\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name'         => $this->faker->name(),
            'phone_number' => '010' . $this->faker->numerify('########'),
            'email'        => $this->faker->optional()->safeEmail(),
            'address'      => $this->faker->optional()->address(),
            'governorate'  => $this->faker->randomElement(['القاهرة', 'الإسكندرية', 'الجيزة', 'أسيوط']),
            'region'       => $this->faker->optional()->city(),
            'is_blacklisted' => false,
            'total_orders'   => 0,
            'total_spent'    => 0,
            'total_returned' => 0,
            'orders_count'   => 0,
        ];
    }
}
