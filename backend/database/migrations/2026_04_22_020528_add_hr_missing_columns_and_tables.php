<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add missing columns to employees table
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'email')) {
                $table->string('email')->nullable()->after('name');
            }
            
            if (!Schema::hasColumn('employees', 'deleted_at')) {
                $table->softDeletes();
            }
        });
        
        // Add missing columns to payroll_periods table
        Schema::table('payroll_periods', function (Blueprint $table) {
            if (!Schema::hasColumn('payroll_periods', 'store_id')) {
                $table->foreignId('store_id')->nullable()->after('id')->constrained('stores')->onDelete('cascade');
            }
            
            if (!Schema::hasColumn('payroll_periods', 'start_date')) {
                $table->date('start_date')->nullable()->after('store_id');
            }
            
            if (!Schema::hasColumn('payroll_periods', 'end_date')) {
                $table->date('end_date')->nullable()->after('start_date');
            }
        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payroll_periods', function (Blueprint $table) {
            $table->dropForeign(['store_id']);
            $table->dropColumn(['store_id', 'start_date', 'end_date']);
        });
        
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['email', 'deleted_at']);
        });
    }
};
