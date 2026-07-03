<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents; 
    public function run(): void
    {
        // Core seeders only — these set up roles, users, catalog and lookups.
        // Demo transactional data (orders, revenues, expenses, campaigns, shipments)
        // is excluded by default so dashboards reflect real data.
        // Run them manually with:  php artisan db:seed --class=AccountingSeeder
        $this->call([
            RolesAndPermissionsSeeder::class,
            UsersSeeder::class,
            CatalogSeeder::class,
            InventorySeeder::class,
            FollowupTypesSeeder::class,
            WhatsAppTemplatesSeeder::class,
        ]);
    }
}
