<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'link_source')) {
                $table->string('link_source', 30)->default('order')->after('waybill_number');
            }
            if (!Schema::hasColumn('shipments', 'bosta_state')) {
                $table->unsignedSmallInteger('bosta_state')->nullable()->after('bosta_tracking_number');
            }
            if (!Schema::hasColumn('shipments', 'bosta_type')) {
                $table->string('bosta_type', 40)->nullable()->after('bosta_state');
            }
            if (!Schema::hasColumn('shipments', 'bosta_cod')) {
                $table->decimal('bosta_cod', 12, 2)->nullable()->after('bosta_type');
            }
            if (!Schema::hasColumn('shipments', 'bosta_event_at')) {
                $table->timestamp('bosta_event_at')->nullable()->after('bosta_cod');
            }
            if (!Schema::hasColumn('shipments', 'bosta_delivery_promise_date')) {
                $table->date('bosta_delivery_promise_date')->nullable()->after('bosta_event_at');
            }
            if (!Schema::hasColumn('shipments', 'bosta_attempts')) {
                $table->unsignedTinyInteger('bosta_attempts')->default(0)->after('bosta_delivery_promise_date');
            }
            if (!Schema::hasColumn('shipments', 'bosta_exception_code')) {
                $table->string('bosta_exception_code', 40)->nullable()->after('bosta_attempts');
            }
            if (!Schema::hasColumn('shipments', 'bosta_exception_reason')) {
                $table->string('bosta_exception_reason')->nullable()->after('bosta_exception_code');
            }
            if (!Schema::hasColumn('shipments', 'bosta_confirmed_delivery')) {
                $table->boolean('bosta_confirmed_delivery')->default(false)->after('bosta_exception_reason');
            }
            if (!Schema::hasColumn('shipments', 'bosta_last_payload')) {
                $table->json('bosta_last_payload')->nullable()->after('bosta_confirmed_delivery');
            }
            if (!Schema::hasColumn('shipments', 'bosta_last_synced_at')) {
                $table->timestamp('bosta_last_synced_at')->nullable()->after('bosta_last_payload');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $cols = [
                'link_source', 'bosta_state', 'bosta_type', 'bosta_cod',
                'bosta_event_at', 'bosta_delivery_promise_date', 'bosta_attempts',
                'bosta_exception_code', 'bosta_exception_reason',
                'bosta_confirmed_delivery', 'bosta_last_payload', 'bosta_last_synced_at',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('shipments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
