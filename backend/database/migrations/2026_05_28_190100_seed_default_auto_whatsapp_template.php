<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::table('whatsapp_template_categories')->where('name', 'رسائل تلقائية')->exists()) {
            DB::table('whatsapp_template_categories')->insert([
                'name'       => 'رسائل تلقائية',
                'sort_order' => 0,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $categoryId = DB::table('whatsapp_template_categories')
            ->where('name', 'رسائل تلقائية')
            ->value('id');

        if (!$categoryId || DB::table('whatsapp_templates')->where('name', 'تأكيد الطلب التلقائي')->exists()) {
            return;
        }

        DB::table('whatsapp_templates')->insert([
            'category_id'   => $categoryId,
            'name'          => 'تأكيد الطلب التلقائي',
            'body'          => "السلام عليكم\nتم تأكيد طلبك بنجاح:-\n{{order_details}}",
            'message_type'  => 'auto',
            'variables'     => json_encode(['order_details'], JSON_UNESCAPED_UNICODE),
            'auto_fields'   => json_encode([
                'customer_name',
                'order_number',
                'governorate',
                'customer_address',
                'store_name',
                'products_summary',
                'deposit_amount',
                'discount_amount',
                'shipping_cost',
                'total_amount',
                'remaining_amount',
            ], JSON_UNESCAPED_UNICODE),
            'sort_order'    => 0,
            'is_active'     => true,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('whatsapp_templates')
            ->where('name', 'تأكيد الطلب التلقائي')
            ->where('message_type', 'auto')
            ->delete();
    }
};
