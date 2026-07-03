<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Shipping\Models\ShippingCompany;
use App\Models\User;

class ShippingSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('email', 'admin@mutfasla.com')->value('id') ?? User::first()?->id;

        $govRates = [
            'القاهرة'      => 35,
            'الجيزة'       => 35,
            'الإسكندرية'   => 45,
            'المنصورة'     => 50,
            'طنطا'         => 50,
            'أسيوط'        => 60,
            'الإسماعيلية'  => 55,
            'بورسعيد'      => 55,
            'السويس'       => 55,
            'الأقصر'       => 65,
            'أسوان'        => 65,
        ];

        // ── Shipping Companies ────────────────────────────────────────────────
        $companies = [
            ['name' => 'Bosta',    'phone' => '19191'],
            ['name' => 'Aramex',   'phone' => '16116'],
            ['name' => 'J&T Express', 'phone' => '19003'],
        ];

        foreach ($companies as $co) {
            $company = ShippingCompany::firstOrCreate(
                ['name' => $co['name']],
                ['phone' => $co['phone'], 'is_active' => true, 'created_by' => $adminId]
            );

            if ($company->rates()->count() === 0) {
                foreach ($govRates as $gov => $rate) {
                    $company->rates()->create(['governorate' => $gov, 'rate' => $rate]);
                }
            }
        }

    }
}
