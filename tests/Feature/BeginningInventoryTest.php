<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeginningInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_beginning_inventory(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('beginning-inventory.index'));

        $response->assertOk();
    }

    public function test_beginning_inventory_list_can_be_filtered_by_transaction_date_range(): void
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
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'reference_no' => 'BEG-20260617-000001',
            'quantity_in' => 5,
            'quantity_out' => 0,
            'unit_cost' => 5,
            'transaction_date' => '2026-06-17',
        ]);

        $this->actingAs($user)->get(route('beginning-inventory.index', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
        ]))->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('movements.data', 1)
                ->where('filters.date_from', '2026-06-17')
                ->where('filters.date_to', '2026-06-17')
            );
    }

    public function test_beginning_inventory_list_can_be_sorted_by_reference_no(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        foreach (['BEG-20260617-000001', 'BEG-20260617-000002'] as $referenceNo) {
            InventoryMovement::create([
                'product_id' => $product->id,
                'transaction_type' => InventoryMovement::TYPE_BEGINNING,
                'reference_no' => $referenceNo,
                'quantity_in' => 10,
                'quantity_out' => 0,
                'unit_cost' => 5,
                'transaction_date' => '2026-06-17',
            ]);
        }

        $this->actingAs($user)->get(route('beginning-inventory.index', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
            'sort' => 'reference_no',
            'direction' => 'desc',
        ]))->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('movements.data.0.reference_no', 'BEG-20260617-000002')
                ->where('filters.sort', 'reference_no')
                ->where('filters.direction', 'desc')
            );
    }

    public function test_authenticated_user_can_post_beginning_inventory(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $response = $this->actingAs($user)->post(route('beginning-inventory.store'), [
            'product_id' => $product->id,
            'quantity' => '12.500',
            'unit_cost' => '8.25',
            'transaction_date' => '2026-06-16',
            'remarks' => 'Opening stock',
        ]);

        $response->assertRedirect(route('beginning-inventory.index'));

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'reference_no' => 'BEG-20260616-000001',
            'quantity_in' => '12.500',
            'quantity_out' => '0.000',
            'unit_cost' => '8.25',
            'created_by' => $user->id,
        ]);

        $this->assertEquals(
            '2026-06-16',
            InventoryMovement::first()->transaction_date->toDateString(),
        );
    }

    public function test_beginning_inventory_number_increments_per_day(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        foreach (['1.000', '2.000'] as $quantity) {
            $this->actingAs($user)->post(route('beginning-inventory.store'), [
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_cost' => '5.00',
                'transaction_date' => '2026-06-16',
            ]);
        }

        $this->assertDatabaseHas('inventory_movements', [
            'reference_no' => 'BEG-20260616-000001',
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'reference_no' => 'BEG-20260616-000002',
        ]);
    }

    public function test_beginning_inventory_quantity_must_be_positive(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $response = $this->actingAs($user)->from(route('beginning-inventory.create'))->post(route('beginning-inventory.store'), [
            'product_id' => $product->id,
            'quantity' => '0',
            'unit_cost' => '5.00',
            'transaction_date' => '2026-06-16',
        ]);

        $response->assertRedirect(route('beginning-inventory.create'));
        $response->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    private function createProduct(): Product
    {
        $category = Category::create([
            'category_code' => 'OPEN',
            'category_name' => 'Opening',
            'status' => Category::STATUS_ACTIVE,
        ]);

        return Product::create([
            'product_code' => 'OPEN-ITEM',
            'product_name' => 'Opening Item',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 10,
            'current_cost' => 5,
            'status' => Product::STATUS_ACTIVE,
        ]);
    }
}
