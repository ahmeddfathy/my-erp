<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('account_type', 30)->default('cash'); // cash, bank, e_wallet, other
            $table->string('institution')->nullable();
            $table->string('account_identifier', 80)->nullable();
            $table->decimal('current_balance', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cash_account_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->cascadeOnDelete();
            $table->string('direction', 10); // in | out
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_after', 14, 2);
            $table->string('reference_type', 40); // revenue, expense, opening_balance, adjustment
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
        });

        Schema::table('revenues', function (Blueprint $table) {
            if (! Schema::hasColumn('revenues', 'cash_account_id')) {
                $table->foreignId('cash_account_id')->nullable()->after('order_id')->constrained('cash_accounts')->nullOnDelete();
            }
        });

        Schema::table('expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('expenses', 'cash_account_id')) {
                $after = Schema::hasColumn('expenses', 'beneficiary_user_id') ? 'beneficiary_user_id' : 'reference_id';
                $table->foreignId('cash_account_id')->nullable()->after($after)->constrained('cash_accounts')->nullOnDelete();
            }
        });


    }

    public function down(): void
    {

        if (Schema::hasColumn('expenses', 'cash_account_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropConstrainedForeignId('cash_account_id');
            });
        }
        if (Schema::hasColumn('revenues', 'cash_account_id')) {
            Schema::table('revenues', function (Blueprint $table) {
                $table->dropConstrainedForeignId('cash_account_id');
            });
        }

        Schema::dropIfExists('cash_account_transactions');
        Schema::dropIfExists('cash_accounts');
    }
};
