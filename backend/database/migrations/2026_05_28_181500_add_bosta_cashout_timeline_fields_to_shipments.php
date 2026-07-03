<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('bosta_payment_status', 50)->nullable()->after('bosta_cashout_id');
            $table->timestamp('bosta_completed_at')->nullable()->after('bosta_payment_status');
            $table->timestamp('bosta_confirmed_at')->nullable()->after('bosta_completed_at');
            $table->timestamp('bosta_paid_at')->nullable()->after('bosta_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'bosta_payment_status',
                'bosta_completed_at',
                'bosta_confirmed_at',
                'bosta_paid_at',
            ]);
        });
    }
};
