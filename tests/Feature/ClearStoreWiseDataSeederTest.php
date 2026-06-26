<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ClearStoreWiseDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClearStoreWiseDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_clears_storewise_data_but_keeps_users(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'category_code' => 'DRINKS',
            'category_name' => 'Drinks',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $product = Product::create([
            'product_code' => 'COKE',
            'product_name' => 'Coke',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 25,
            'current_cost' => 15,
            'status' => Product::STATUS_ACTIVE,
        ]);

        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'reference_no' => 'BEG-20260618-000001',
            'quantity_in' => 10,
            'quantity_out' => 0,
            'unit_cost' => 15,
            'transaction_date' => '2026-06-18',
        ]);
        AppSetting::create([
            'key' => 'store_name',
            'value' => 'Demo Store',
        ]);

        $this->seed(ClearStoreWiseDataSeeder::class);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => $user->email,
        ]);
        $this->assertDatabaseCount('categories', 0);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertDatabaseCount('app_settings', 0);
    }
}
