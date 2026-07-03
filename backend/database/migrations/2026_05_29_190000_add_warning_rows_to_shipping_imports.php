<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipping_imports', function (Blueprint $table) {
            if (!Schema::hasColumn('shipping_imports', 'warning_rows')) {
                $table->unsignedInteger('warning_rows')->default(0)->after('success_rows');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipping_imports', function (Blueprint $table) {
            if (Schema::hasColumn('shipping_imports', 'warning_rows')) {
                $table->dropColumn('warning_rows');
            }
        });
    }
};
