<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('primary_role_id')->nullable()->after('assigned_store_id');
            $table->foreign('primary_role_id')->references('id')->on('roles')->nullOnDelete();
        });

        $pivot = config('permission.table_names.model_has_roles', 'model_has_roles');
        $modelKey = config('permission.column_names.model_morph_key', 'model_id');
        $roleKey = config('permission.column_names.role_pivot_key', 'role_id');

        User::query()->orderBy('id')->chunkById(100, function ($users) use ($pivot, $modelKey, $roleKey) {
            foreach ($users as $user) {
                $firstRoleId = DB::table($pivot)
                    ->where('model_type', User::class)
                    ->where($modelKey, $user->id)
                    ->orderBy($roleKey)
                    ->value($roleKey);

                if ($firstRoleId) {
                    DB::table('users')->where('id', $user->id)->update(['primary_role_id' => $firstRoleId]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['primary_role_id']);
            $table->dropColumn('primary_role_id');
        });
    }
};
