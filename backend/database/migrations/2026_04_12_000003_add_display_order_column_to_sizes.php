<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add display_order to sizes table if it doesn't exist
        if (Schema::hasTable('sizes') && !Schema::hasColumn('sizes', 'display_order')) {
            Schema::table('sizes', function (Blueprint $table) {
                $table->unsignedInteger('display_order')->default(0)->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sizes') && Schema::hasColumn('sizes', 'display_order')) {
            Schema::table('sizes', function (Blueprint $table) {
                $table->dropColumn('display_order');
            });
        }
    }
};
