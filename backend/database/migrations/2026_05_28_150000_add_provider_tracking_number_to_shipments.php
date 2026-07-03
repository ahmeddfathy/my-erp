<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'provider_tracking_number')) {
                $table->string('provider_tracking_number', 100)->nullable()->after('provider_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasColumn('shipments', 'provider_tracking_number')) {
                $table->dropColumn('provider_tracking_number');
            }
        });
    }
};
