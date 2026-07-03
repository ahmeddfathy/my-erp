<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $rows = [
            ['key' => 'bosta_api_key',              'value' => '',                              'type' => 'string', 'label' => 'مفتاح API بوسطة',                         'group' => 'bosta'],
            ['key' => 'bosta_base_url',             'value' => 'https://app.bosta.co/api/v2',  'type' => 'string', 'label' => 'رابط API بوسطة (Base URL)',                'group' => 'bosta'],
            ['key' => 'bosta_business_location_id', 'value' => '',                              'type' => 'string', 'label' => 'معرّف الموقع التجاري (businessLocationId)', 'group' => 'bosta'],
            ['key' => 'bosta_webhook_secret',       'value' => '',                              'type' => 'string', 'label' => 'كود سر الـ Webhook',                       'group' => 'bosta'],
            ['key' => 'bosta_package_type',         'value' => 'Small',                        'type' => 'string', 'label' => 'نوع الطرد الافتراضي',                      'group' => 'bosta'],
            ['key' => 'bosta_default_district_id',  'value' => '',                              'type' => 'string', 'label' => 'معرّف المنطقة الافتراضية (districtId)',     'group' => 'bosta'],
        ];

        foreach ($rows as $row) {
            DB::table('settings')->insertOrIgnore(array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', [
            'bosta_api_key',
            'bosta_base_url',
            'bosta_business_location_id',
            'bosta_webhook_secret',
            'bosta_package_type',
            'bosta_default_district_id',
        ])->delete();
    }
};
