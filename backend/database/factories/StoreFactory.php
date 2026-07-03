<?php

namespace Database\Factories;

use App\Modules\Foundation\StoresIntegrations\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StoreFactory extends Factory
{
    protected $model = Store::class;

    public function definition(): array
    {
        $name = $this->faker->company();
        return [
            'name'      => $name,
            'slug'      => Str::slug($name) . '-' . Str::random(4),
            'domain'    => $this->faker->optional()->domainName(),
            'is_active' => true,
        ];
    }
}
