<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Add slug column to stores table if it doesn't already exist.
     * Safe to run even if the column was already created by the original migration.
     */
    public function up(): void
    {
        // 1. Add the column if missing
        if (!Schema::hasColumn('stores', 'slug')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->string('slug')->nullable()->after('name');
            });
        }

        // 2. Back-fill slugs for any existing rows that have none
        DB::table('stores')->whereNull('slug')->orWhere('slug', '')->get()->each(function ($store) {
            $base = Str::slug($store->name) ?: 'store';
            $slug = $base;
            $i    = 1;
            while (DB::table('stores')->where('slug', $slug)->where('id', '!=', $store->id)->exists()) {
                $slug = $base . '-' . $i++;
            }
            DB::table('stores')->where('id', $store->id)->update(['slug' => $slug]);
        });

        // 3. Now make the column NOT NULL + add unique index (only if not already unique)
        Schema::table('stores', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->change();
        });

        // Add unique index if it doesn't exist
        $indexExists = false;
        try {
            $driver = DB::getDriverName();
            if ($driver === 'sqlite') {
                $indexes = DB::select("PRAGMA index_list('stores')");
                foreach ($indexes as $index) {
                    if ($index->name === 'stores_slug_unique') {
                        $indexExists = true;
                        break;
                    }
                }
            } else {
                $indexes = DB::select("SHOW INDEX FROM stores WHERE Key_name = 'stores_slug_unique'");
                $indexExists = !empty($indexes);
            }
        } catch (\Exception $e) {
            $indexExists = false;
        }

        if (!$indexExists) {
            Schema::table('stores', function (Blueprint $table) {
                $table->unique('slug', 'stores_slug_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('stores', 'slug')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->dropColumn('slug');
            });
        }
    }
};
