<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasStoreId = Schema::hasColumn('stores', 'easy_orders_store_id');
        $hasWebhookSecret = Schema::hasColumn('stores', 'easy_orders_webhook_secret');

        if ($hasStoreId && $hasWebhookSecret) {
            return;
        }

        Schema::table('stores', function (Blueprint $table) use ($hasStoreId, $hasWebhookSecret) {
            if (!$hasStoreId) {
                $table->string('easy_orders_store_id')->nullable()->after('easy_orders_token');
            }

            if (!$hasWebhookSecret) {
                $table->string('easy_orders_webhook_secret')->nullable()->after('easy_orders_store_id');
            }
        });
    }

    public function down(): void
    {
        $dropColumns = [];

        if (Schema::hasColumn('stores', 'easy_orders_webhook_secret')) {
            $dropColumns[] = 'easy_orders_webhook_secret';
        }

        if (Schema::hasColumn('stores', 'easy_orders_store_id')) {
            $dropColumns[] = 'easy_orders_store_id';
        }

        if (empty($dropColumns)) {
            return;
        }

        Schema::table('stores', function (Blueprint $table) use ($dropColumns) {
            $table->dropColumn($dropColumns);
        });
    }
};
