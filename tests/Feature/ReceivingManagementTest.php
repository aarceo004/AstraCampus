<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductCost;
use App\Models\ReceivingHeader;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceivingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_receiving(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('receiving.index'));

        $response->assertOk();
    }

    public function test_receiving_list_can_be_filtered_by_receiving_date_range(): void
    {
        $user = User::factory()->create();

        ReceivingHeader::create([
            'receiving_no' => 'REC-20260615-000001',
            'receiving_date' => '2026-06-15',
            'status' => ReceivingHeader::STATUS_POSTED,
            'created_by' => $user->id,
            'posted_by' => $user->id,
            'posted_at' => '2026-06-15 09:00:00',
        ]);

        ReceivingHeader::create([
            'receiving_no' => 'REC-20260617-000001',
            'receiving_date' => '2026-06-17',
            'status' => ReceivingHeader::STATUS_POSTED,
            'created_by' => $user->id,
            'posted_by' => $user->id,
            'posted_at' => '2026-06-17 09:00:00',
        ]);

        $this->actingAs($user)->get(route('receiving.index', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
        ]))->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('receivings.data', 1)
                ->where('filters.date_from', '2026-06-17')
                ->where('filters.date_to', '2026-06-17')
            );
    }

    public function test_receiving_list_can_be_sorted_by_supplier(): void
    {
        $user = User::factory()->create();

        foreach (['Zulu Supplier', 'Alpha Supplier'] as $index => $supplier) {
            ReceivingHeader::create([
                'receiving_no' => 'REC-20260617-00000'.($index + 1),
                'receiving_date' => '2026-06-17',
                'supplier_name' => $supplier,
                'status' => ReceivingHeader::STATUS_POSTED,
                'created_by' => $user->id,
                'posted_by' => $user->id,
                'posted_at' => '2026-06-17 09:00:00',
            ]);
        }

        $this->actingAs($user)->get(route('receiving.index', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
            'sort' => 'supplier_name',
            'direction' => 'asc',
        ]))->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('receivings.data.0.supplier_name', 'Alpha Supplier')
                ->where('filters.sort', 'supplier_name')
                ->where('filters.direction', 'asc')
            );
    }

    public function test_authenticated_user_can_post_receiving(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $response = $this->actingAs($user)->post(route('receiving.store'), [
            'receiving_date' => '2026-06-16',
            'supplier_name' => 'ABC Supplier',
            'remarks' => 'Initial receiving',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '5.000',
                    'unit_cost' => '12.50',
                ],
            ],
        ]);

        $receiving = ReceivingHeader::first();

        $response->assertRedirect(route('receiving.show', $receiving));

        $this->assertSame('REC-20260616-000001', $receiving->receiving_no);
        $this->assertSame(ReceivingHeader::STATUS_POSTED, $receiving->status);

        $this->assertDatabaseHas('receiving_details', [
            'receiving_id' => $receiving->id,
            'product_id' => $product->id,
            'quantity' => '5.000',
            'unit_cost' => '12.50',
            'total_cost' => '62.50',
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_RECEIVING,
            'reference_no' => 'REC-20260616-000001',
            'reference_id' => $receiving->id,
            'quantity_in' => '5.000',
            'quantity_out' => '0.000',
            'unit_cost' => '12.50',
        ]);

        $this->assertDatabaseHas('product_costs', [
            'product_id' => $product->id,
            'cost' => '12.50',
            'created_by' => $user->id,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'current_cost' => '12.50',
            'updated_by' => $user->id,
        ]);

        $this->assertSame('2026-06-16', ProductCost::first()->effective_date->toDateString());
    }

    public function test_authenticated_user_can_view_receiving_details(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->actingAs($user)->post(route('receiving.store'), [
            'receiving_date' => '2026-06-16',
            'supplier_name' => 'ABC Supplier',
            'remarks' => 'Viewable receiving',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '5.000',
                    'unit_cost' => '12.50',
                ],
            ],
        ]);

        $receiving = ReceivingHeader::first();

        $this->actingAs($user)->get(route('receiving.show', $receiving))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Receiving/Show')
                ->where('receiving.receiving_no', 'REC-20260616-000001')
                ->where('receiving.details.0.product.product_code', 'REC-ITEM')
                ->where('receiving.details.0.quantity', '5.000')
            );
    }

    public function test_authenticated_user_can_open_receiving_printout(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->actingAs($user)->post(route('receiving.store'), [
            'receiving_date' => '2026-06-16',
            'supplier_name' => 'ABC Supplier',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '5.000',
                    'unit_cost' => '12.50',
                ],
            ],
        ]);

        $receiving = ReceivingHeader::first();

        $this->actingAs($user)->get(route('receiving.print', $receiving))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Receiving/Print')
                ->where('receiving.receiving_no', 'REC-20260616-000001')
                ->where('receiving.details.0.product.product_code', 'REC-ITEM')
                ->where('settings.store_name', 'StoreWise')
            );
    }

    public function test_average_costing_updates_current_cost_using_weighted_average(): void
    {
        AppSetting::create([
            'key' => 'inventory_costing_method',
            'value' => 'average_cost',
        ]);

        $user = User::factory()->create();
        $product = $this->createProduct();

        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'reference_no' => 'BEG-20260616-000001',
            'quantity_in' => '10.000',
            'quantity_out' => '0.000',
            'unit_cost' => '8.00',
            'transaction_date' => '2026-06-16',
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->post(route('receiving.store'), [
            'receiving_date' => '2026-06-16',
            'supplier_name' => 'ABC Supplier',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '10.000',
                    'unit_cost' => '12.00',
                ],
            ],
        ]);

        $response->assertRedirect(route('receiving.show', ReceivingHeader::first()));

        $this->assertDatabaseHas('receiving_details', [
            'product_id' => $product->id,
            'quantity' => '10.000',
            'unit_cost' => '12.00',
            'total_cost' => '120.00',
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_RECEIVING,
            'quantity_in' => '10.000',
            'unit_cost' => '12.00',
        ]);
        $this->assertDatabaseHas('product_costs', [
            'product_id' => $product->id,
            'cost' => '10.00',
            'created_by' => $user->id,
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'current_cost' => '10.00',
        ]);
    }

    public function test_receiving_number_increments_per_day(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        foreach (['5.000', '6.000'] as $quantity) {
            $this->actingAs($user)->post(route('receiving.store'), [
                'receiving_date' => '2026-06-16',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'unit_cost' => '10.00',
                    ],
                ],
            ]);
        }

        $this->assertDatabaseHas('receiving_header', [
            'receiving_no' => 'REC-20260616-000001',
        ]);
        $this->assertDatabaseHas('receiving_header', [
            'receiving_no' => 'REC-20260616-000002',
        ]);
    }

    public function test_posted_receiving_can_be_cancelled_with_reverse_movement(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->actingAs($user)->post(route('receiving.store'), [
            'receiving_date' => '2026-06-16',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '4.000',
                    'unit_cost' => '11.00',
                ],
            ],
        ]);

        $receiving = ReceivingHeader::first();

        $response = $this->actingAs($user)->post(route('receiving.cancel', $receiving), [
            'cancellation_reason' => 'Wrong delivery',
        ]);

        $response->assertRedirect(route('receiving.index'));

        $this->assertDatabaseHas('receiving_header', [
            'id' => $receiving->id,
            'status' => ReceivingHeader::STATUS_CANCELLED,
            'cancelled_by' => $user->id,
            'cancellation_reason' => 'Wrong delivery',
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_RECEIVING_CANCEL,
            'reference_no' => $receiving->receiving_no,
            'reference_id' => $receiving->id,
            'quantity_in' => '0.000',
            'quantity_out' => '4.000',
            'unit_cost' => '11.00',
            'remarks' => 'Wrong delivery',
        ]);
    }

    private function createProduct(): Product
    {
        $category = Category::create([
            'category_code' => 'REC',
            'category_name' => 'Receiving',
            'status' => Category::STATUS_ACTIVE,
        ]);

        return Product::create([
            'product_code' => 'REC-ITEM',
            'product_name' => 'Receiving Item',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 20,
            'current_cost' => 8,
            'status' => Product::STATUS_ACTIVE,
        ]);
    }
}
