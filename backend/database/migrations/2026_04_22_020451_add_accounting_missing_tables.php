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
        // Add missing columns to expenses table
        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'receipt_path')) {
                $table->string('receipt_path')->nullable()->after('description');
            }
            
            if (!Schema::hasColumn('expenses', 'recorded_by')) {
                $table->foreignId('recorded_by')->nullable()->after('receipt_path')->constrained('users')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('expenses', 'deleted_at')) {
                $table->softDeletes();
            }
        });
        
        // Add indexes to expenses table (using try-catch to handle duplicates)
        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->index('store_id', 'idx_expenses_store_id');
            });
        } catch (\Exception $e) {
            // Index already exists, skip
        }
        
        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->index('category', 'idx_expenses_category');
            });
        } catch (\Exception $e) {
            // Index already exists, skip
        }
        
        try {
            Schema::table('expenses', function (Blueprint $table) {
                $table->index('expense_date', 'idx_expenses_date');
            });
        } catch (\Exception $e) {
            // Index already exists, skip
        }
        
        // Fix existing revenues data before adding new columns
        if (Schema::hasTable('revenues')) {
            // FIX: Use CURRENT_TIMESTAMP instead of NOW() — SQLite compatible
            \DB::statement("UPDATE revenues SET created_at = CURRENT_TIMESTAMP WHERE created_at = '0000-00-00 00:00:00' OR created_at IS NULL");
        }
        
        // Add missing columns to revenues table
        Schema::table('revenues', function (Blueprint $table) {
            if (!Schema::hasColumn('revenues', 'store_id')) {
                $table->foreignId('store_id')->nullable()->after('id')->constrained('stores')->onDelete('cascade');
            }
            
            if (!Schema::hasColumn('revenues', 'source')) {
                $table->string('source')->default('order')->after('store_id');
            }
            
            if (!Schema::hasColumn('revenues', 'description')) {
                $table->text('description')->nullable()->after('amount');
            }
            
            if (!Schema::hasColumn('revenues', 'revenue_date')) {
                $table->date('revenue_date')->nullable()->after('description');
            }
            
            if (!Schema::hasColumn('revenues', 'recorded_by')) {
                $table->foreignId('recorded_by')->nullable()->after('revenue_date')->constrained('users')->onDelete('set null');
            }
        });
        
        // Set revenue_date to created_at date for existing records
        if (Schema::hasColumn('revenues', 'revenue_date')) {
            \DB::statement("UPDATE revenues SET revenue_date = DATE(created_at) WHERE revenue_date IS NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('revenues', function (Blueprint $table) {
            $table->dropForeign(['store_id']);
            $table->dropForeign(['recorded_by']);
            $table->dropColumn(['store_id', 'source', 'description', 'revenue_date', 'recorded_by']);
        });
        
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('idx_expenses_store_id');
            $table->dropIndex('idx_expenses_category');
            $table->dropIndex('idx_expenses_date');
            $table->dropForeign(['recorded_by']);
            $table->dropColumn(['receipt_path', 'recorded_by', 'deleted_at']);
        });
    }
};
