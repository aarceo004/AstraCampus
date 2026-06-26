<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedBeginningInventoryCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_random_beginning_inventory_for_products(): void
    {
        User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::create([
            'category_code' => 'CMD',
            'category_name' => 'Command Items',
            'status' => Category::STATUS_ACTIVE,
        ]);
        Product::create([
            'product_code' => 'CMD-001',
            'product_name' => 'Command Product 1',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 20,
            'current_cost' => 8,
            'status' => Product::STATUS_ACTIVE,
        ]);
        Product::create([
            'product_code' => 'CMD-002',
            'product_name' => 'Command Product 2',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 30,
            'current_cost' => 12,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $this->artisan('inventory:seed-beginning', [
            '--min' => 5,
            '--max' => 5,
            '--date' => '2026-06-17',
        ])->assertSuccessful();

        $this->assertDatabaseCount('inventory_movements', 2);
        $this->assertDatabaseHas('inventory_movements', [
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'quantity_in' => '5.000',
            'quantity_out' => '0.000',
            'transaction_date' => '2026-06-17 00:00:00',
        ]);
    }

    public function test_command_skips_products_with_existing_beginning_inventory_by_default(): void
    {
        $category = Category::create([
            'category_code' => 'SKIP',
            'category_name' => 'Skip Items',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $product = Product::create([
            'product_code' => 'SKIP-001',
            'product_name' => 'Skip Product',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 20,
            'current_cost' => 8,
            'status' => Product::STATUS_ACTIVE,
        ]);
        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'reference_no' => 'BEG-EXISTING',
            'quantity_in' => 10,
            'quantity_out' => 0,
            'unit_cost' => 8,
            'transaction_date' => '2026-06-17',
        ]);

        $this->artisan('inventory:seed-beginning', [
            '--min' => 5,
            '--max' => 5,
        ])->assertSuccessful();

        $this->assertDatabaseCount('inventory_movements', 1);
    }
}
