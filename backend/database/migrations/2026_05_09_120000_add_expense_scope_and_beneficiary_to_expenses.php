<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('expense_scope', 20)->default('business')->after('reference_id');
            $table->foreignId('beneficiary_user_id')->nullable()->after('expense_scope')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('beneficiary_user_id');
            $table->dropColumn('expense_scope');
        });
    }
};
