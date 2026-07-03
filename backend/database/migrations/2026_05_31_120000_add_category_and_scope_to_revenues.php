<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revenues', function (Blueprint $table) {
            if (! Schema::hasColumn('revenues', 'category_id')) {
                $table->unsignedBigInteger('category_id')->nullable()->after('order_id');
                $table->foreign('category_id')->references('id')->on('revenue_categories')->nullOnDelete();
            }
            if (! Schema::hasColumn('revenues', 'revenue_scope')) {
                $table->string('revenue_scope', 30)->default('business')->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('revenues', function (Blueprint $table) {
            if (Schema::hasColumn('revenues', 'category_id')) {
                $table->dropForeign(['category_id']);
                $table->dropColumn('category_id');
            }
            if (Schema::hasColumn('revenues', 'revenue_scope')) {
                $table->dropColumn('revenue_scope');
            }
        });
    }
};
