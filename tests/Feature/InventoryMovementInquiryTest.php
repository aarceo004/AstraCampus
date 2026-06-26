<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryMovementInquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_inventory_movements(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('inventory-movements.index'));

        $response->assertOk();
    }

    public function test_authenticated_user_can_view_stock_balance(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('inventory-balance.index'));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('balances.data')
            );
    }

    public function test_stock_balance_list_is_paginated(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'category_code' => 'INV',
            'category_name' => 'Inventory',
            'status' => Category::STATUS_ACTIVE,
        ]);

        foreach (range(1, 18) as $index) {
            $product = Product::create([
                'product_code' => 'INV-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'product_name' => 'Inventory Item '.$index,
                'category_id' => $category->id,
                'uom' => 'PCS',
                'selling_price' => 10,
                'current_cost' => 5,
                'status' => Product::STATUS_ACTIVE,
            ]);

            InventoryMovement::create([
                'product_id' => $product->id,
                'transaction_type' => InventoryMovement::TYPE_BEGINNING,
                'reference_no' => 'BEG-20260617-'.str_pad((string) $index, 6, '0', STR_PAD_LEFT),
                'quantity_in' => 1,
                'quantity_out' => 0,
                'unit_cost' => 5,
                'transaction_date' => '2026-06-17',
            ]);
        }

        $this->actingAs($user)->get(route('inventory-balance.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('balances.data', 15)
                ->where('balances.total', 18)
            );
    }

    public function test_inventory_movement_list_can_be_filtered_by_transaction_date_range(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'reference_no' => 'BEG-20260615-000001',
            'quantity_in' => 10,
            'quantity_out' => 0,
            'unit_cost' => 5,
            'transaction_date' => '2026-06-15',
        ]);

        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_RECEIVING,
            'reference_no' => 'REC-20260617-000001',
            'quantity_in' => 5,
            'quantity_out' => 0,
            'unit_cost' => 5,
            'transaction_date' => '2026-06-17',
        ]);

        $this->actingAs($user)->get(route('inventory-movements.index', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
        ]))->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('movements.data', 1)
                ->where('filters.date_from', '2026-06-17')
                ->where('filters.date_to', '2026-06-17')
            );
    }

    public function test_inventory_movement_list_can_be_sorted_by_quantity_out(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        foreach ([1, 4] as $index => $quantityOut) {
            InventoryMovement::create([
                'product_id' => $product->id,
                'transaction_type' => InventoryMovement::TYPE_SALES,
                'reference_no' => 'SAL-20260617-00000'.($index + 1),
                'quantity_in' => 0,
                'quantity_out' => $quantityOut,
                'unit_cost' => 5,
                'transaction_date' => '2026-06-17',
            ]);
        }

        $this->actingAs($user)->get(route('inventory-movements.index', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
            'sort' => 'quantity_out',
            'direction' => 'desc',
        ]))->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('movements.data.0.quantity_out', '4.000')
                ->where('filters.sort', 'quantity_out')
                ->where('filters.direction', 'desc')
            );
    }

    public function test_stock_service_computes_current_stock_from_movements(): void
    {
        $product = $this->createProduct();

        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'reference_no' => 'BEG-20260616-000001',
            'quantity_in' => 10,
            'quantity_out' => 0,
            'unit_cost' => 5,
            'transaction_date' => '2026-06-16',
        ]);

        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_SALES,
            'reference_no' => 'SAL-20260616-000001',
            'quantity_in' => 0,
            'quantity_out' => 3,
            'unit_cost' => 5,
            'transaction_date' => '2026-06-16',
        ]);

        $this->assertSame('7.000', app(StockService::class)->currentStock($product));
    }

    public function test_stock_balance_includes_total_in_total_out_and_current_stock(): void
    {
        $product = $this->createProduct();

        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'reference_no' => 'BEG-20260616-000001',
            'quantity_in' => 15,
            'quantity_out' => 0,
            'unit_cost' => 5,
            'transaction_date' => '2026-06-16',
        ]);

        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_ADJUSTMENT_OUT,
            'reference_no' => 'ADJ-20260616-000001',
            'quantity_in' => 0,
            'quantity_out' => 2,
            'unit_cost' => 5,
            'transaction_date' => '2026-06-16',
        ]);

        $balance = app(StockService::class)->stockBalances()->first();

        $this->assertEquals(15, (float) $balance->total_in);
        $this->assertEquals(2, (float) $balance->total_out);
        $this->assertEquals(13, (float) $balance->current_stock);
    }

    private function createProduct(): Product
    {
        $category = Category::create([
            'category_code' => 'INV',
            'category_name' => 'Inventory',
            'status' => Category::STATUS_ACTIVE,
        ]);

        return Product::create([
            'product_code' => 'INV-ITEM',
            'product_name' => 'Inventory Item',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 10,
            'current_cost' => 5,
            'status' => Product::STATUS_ACTIVE,
        ]);
    }
}
