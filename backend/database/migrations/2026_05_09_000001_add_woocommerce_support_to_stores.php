<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('woocommerce_url')->nullable()->after('easy_orders_store_id');
            $table->string('woocommerce_consumer_key')->nullable()->after('woocommerce_url');
            $table->string('woocommerce_consumer_secret')->nullable()->after('woocommerce_consumer_key');
            $table->string('woocommerce_webhook_secret')->nullable()->after('woocommerce_consumer_secret');
            $table->boolean('is_woocommerce_linked')->default(false)->after('woocommerce_webhook_secret');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'woocommerce_url',
                'woocommerce_consumer_key',
                'woocommerce_consumer_secret',
                'woocommerce_webhook_secret',
                'is_woocommerce_linked',
            ]);
        });
    }
};
