<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Make order_notes.created_by nullable to support system-generated notes
 * (e.g. Bosta NDR webhook notes that have no authenticated user).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_notes', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('order_notes', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by')->nullable(false)->change();
        });
    }
};
