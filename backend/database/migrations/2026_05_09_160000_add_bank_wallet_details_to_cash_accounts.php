<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_accounts', function (Blueprint $table) {
            if (! Schema::hasColumn('cash_accounts', 'bank_account_number')) {
                $table->string('bank_account_number', 40)->nullable()->after('account_identifier');
            }
            if (! Schema::hasColumn('cash_accounts', 'iban')) {
                $table->string('iban', 34)->nullable()->after('bank_account_number');
            }
            if (! Schema::hasColumn('cash_accounts', 'branch')) {
                $table->string('branch', 120)->nullable()->after('iban');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cash_accounts', function (Blueprint $table) {
            $cols = [];
            foreach (['bank_account_number', 'iban', 'branch'] as $c) {
                if (Schema::hasColumn('cash_accounts', $c)) {
                    $cols[] = $c;
                }
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
