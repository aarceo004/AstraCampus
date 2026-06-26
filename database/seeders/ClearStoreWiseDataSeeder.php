<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ClearStoreWiseDataSeeder extends Seeder
{
    /**
     * Clear StoreWise business data while keeping user accounts intact.
     */
    public function run(): void
    {
        $this->command?->warn('Clearing StoreWise transactions, master files, and app settings. Users will be kept.');

        $tables = [
            'sales_items',
            'sales',
            'inventory_adjustment_details',
            'inventory_adjustments',
            'receiving_details',
            'receiving_header',
            'inventory_movements',
            'product_costs',
            'products',
            'categories',
            'app_settings',
        ];

        Schema::withoutForeignKeyConstraints(function () use ($tables) {
            foreach ($tables as $table) {
                DB::table($table)->truncate();
            }
        });

        $this->command?->info('StoreWise data cleared. User accounts were not changed.');
    }
}
