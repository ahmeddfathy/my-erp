<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add updated_by to colors table
        if (Schema::hasTable('colors') && !Schema::hasColumn('colors', 'updated_by')) {
            Schema::table('colors', function (Blueprint $table) {
                $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            });
        }

        // Add updated_by to sizes table
        if (Schema::hasTable('sizes') && !Schema::hasColumn('sizes', 'updated_by')) {
            Schema::table('sizes', function (Blueprint $table) {
                $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('colors') && Schema::hasColumn('colors', 'updated_by')) {
            Schema::table('colors', function (Blueprint $table) {
                $table->dropColumn('updated_by');
            });
        }

        if (Schema::hasTable('sizes') && Schema::hasColumn('sizes', 'updated_by')) {
            Schema::table('sizes', function (Blueprint $table) {
                $table->dropColumn('updated_by');
            });
        }
    }
};
