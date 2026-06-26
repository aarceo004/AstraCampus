<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryAdjustment;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryAdjustmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_inventory_adjustments(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('inventory-adjustments.index'));

        $response->assertOk();
    }

    public function test_adjustment_list_can_be_filtered_by_adjustment_date_range(): void
    {
        $user = User::factory()->create();

        InventoryAdjustment::create([
            'adjustment_no' => 'ADJ-20260615-000001',
            'adjustment_date' => '2026-06-15',
            'adjustment_type' => InventoryAdjustment::TYPE_IN,
            'remarks' => 'Older adjustment',
            'status' => InventoryAdjustment::STATUS_POSTED,
            'created_by' => $user->id,
            'posted_by' => $user->id,
            'posted_at' => '2026-06-15 09:00:00',
        ]);

        InventoryAdjustment::create([
            'adjustment_no' => 'ADJ-20260617-000001',
            'adjustment_date' => '2026-06-17',
            'adjustment_type' => InventoryAdjustment::TYPE_IN,
            'remarks' => 'Current adjustment',
            'status' => InventoryAdjustment::STATUS_POSTED,
            'created_by' => $user->id,
            'posted_by' => $user->id,
            'posted_at' => '2026-06-17 09:00:00',
        ]);

        $this->actingAs($user)->get(route('inventory-adjustments.index', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
        ]))->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('adjustments.data', 1)
                ->where('filters.date_from', '2026-06-17')
                ->where('filters.date_to', '2026-06-17')
            );
    }

    public function test_adjustment_list_can_be_sorted_by_type(): void
    {
        $user = User::factory()->create();

        foreach ([InventoryAdjustment::TYPE_OUT, InventoryAdjustment::TYPE_IN] as $index => $type) {
            InventoryAdjustment::create([
                'adjustment_no' => 'ADJ-20260617-00000'.($index + 1),
                'adjustment_date' => '2026-06-17',
                'adjustment_type' => $type,
                'remarks' => 'Sort seed',
                'status' => InventoryAdjustment::STATUS_POSTED,
                'created_by' => $user->id,
                'posted_by' => $user->id,
                'posted_at' => '2026-06-17 09:00:00',
            ]);
        }

        $this->actingAs($user)->get(route('inventory-adjustments.index', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
            'sort' => 'adjustment_type',
            'direction' => 'asc',
        ]))->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('adjustments.data.0.adjustment_type', InventoryAdjustment::TYPE_IN)
                ->where('filters.sort', 'adjustment_type')
                ->where('filters.direction', 'asc')
            );
    }

    public function test_authenticated_user_can_post_adjustment_in(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $response = $this->actingAs($user)->post(route('inventory-adjustments.store'), [
            'adjustment_date' => '2026-06-17',
            'adjustment_type' => InventoryAdjustment::TYPE_IN,
            'remarks' => 'Found stock',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '3.000',
                    'unit_cost' => '9.50',
                ],
            ],
        ]);

        $adjustment = InventoryAdjustment::first();

        $response->assertRedirect(route('inventory-adjustments.show', $adjustment));

        $this->assertSame('ADJ-20260617-000001', $adjustment->adjustment_no);
        $this->assertSame(InventoryAdjustment::STATUS_POSTED, $adjustment->status);

        $this->assertDatabaseHas('inventory_adjustment_details', [
            'adjustment_id' => $adjustment->id,
            'product_id' => $product->id,
            'quantity' => '3.000',
            'unit_cost' => '9.50',
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_ADJUSTMENT_IN,
            'reference_no' => 'ADJ-20260617-000001',
            'reference_id' => $adjustment->id,
            'quantity_in' => '3.000',
            'quantity_out' => '0.000',
            'unit_cost' => '9.50',
            'remarks' => 'Found stock',
        ]);
    }

    public function test_authenticated_user_can_view_adjustment_details(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->actingAs($user)->post(route('inventory-adjustments.store'), [
            'adjustment_date' => '2026-06-17',
            'adjustment_type' => InventoryAdjustment::TYPE_IN,
            'remarks' => 'Found stock',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '3.000',
                    'unit_cost' => '9.50',
                ],
            ],
        ]);

        $adjustment = InventoryAdjustment::first();

        $this->actingAs($user)->get(route('inventory-adjustments.show', $adjustment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('InventoryAdjustments/Show')
                ->where('adjustment.adjustment_no', 'ADJ-20260617-000001')
                ->where('adjustment.details.0.product.product_code', 'ADJ-ITEM')
                ->where('adjustment.details.0.quantity', '3.000')
            );
    }

    public function test_authenticated_user_can_open_adjustment_printout(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->actingAs($user)->post(route('inventory-adjustments.store'), [
            'adjustment_date' => '2026-06-17',
            'adjustment_type' => InventoryAdjustment::TYPE_IN,
            'remarks' => 'Found stock',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '3.000',
                    'unit_cost' => '9.50',
                ],
            ],
        ]);

        $adjustment = InventoryAdjustment::first();

        $this->actingAs($user)->get(route('inventory-adjustments.print', $adjustment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('InventoryAdjustments/Print')
                ->where('adjustment.adjustment_no', 'ADJ-20260617-000001')
                ->where('adjustment.details.0.product.product_code', 'ADJ-ITEM')
                ->where('settings.store_name', 'StoreWise')
            );
    }

    public function test_authenticated_user_can_post_adjustment_out_when_stock_is_sufficient(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedBeginningStock($product, '10.000');

        $response = $this->actingAs($user)->post(route('inventory-adjustments.store'), [
            'adjustment_date' => '2026-06-17',
            'adjustment_type' => InventoryAdjustment::TYPE_OUT,
            'remarks' => 'Damaged stock',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '4.000',
                    'unit_cost' => '9.50',
                ],
            ],
        ]);

        $adjustment = InventoryAdjustment::first();

        $response->assertRedirect(route('inventory-adjustments.show', $adjustment));

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_ADJUSTMENT_OUT,
            'reference_no' => $adjustment->adjustment_no,
            'reference_id' => $adjustment->id,
            'quantity_in' => '0.000',
            'quantity_out' => '4.000',
            'unit_cost' => '9.50',
            'remarks' => 'Damaged stock',
        ]);
    }

    public function test_adjustment_out_is_blocked_when_stock_is_insufficient(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedBeginningStock($product, '2.000');

        $response = $this->actingAs($user)->from(route('inventory-adjustments.create'))->post(route('inventory-adjustments.store'), [
            'adjustment_date' => '2026-06-17',
            'adjustment_type' => InventoryAdjustment::TYPE_OUT,
            'remarks' => 'Count correction',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '5.000',
                    'unit_cost' => '9.50',
                ],
            ],
        ]);

        $response->assertRedirect(route('inventory-adjustments.create'));
        $response->assertSessionHasErrors('items.0.quantity');

        $this->assertDatabaseCount('inventory_adjustments', 0);
        $this->assertDatabaseMissing('inventory_movements', [
            'transaction_type' => InventoryMovement::TYPE_ADJUSTMENT_OUT,
        ]);
    }

    public function test_posted_adjustment_in_can_be_cancelled_with_reverse_movement(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->actingAs($user)->post(route('inventory-adjustments.store'), [
            'adjustment_date' => '2026-06-17',
            'adjustment_type' => InventoryAdjustment::TYPE_IN,
            'remarks' => 'Found stock',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '3.000',
                    'unit_cost' => '9.50',
                ],
            ],
        ]);

        $adjustment = InventoryAdjustment::first();

        $response = $this->actingAs($user)->post(route('inventory-adjustments.cancel', $adjustment), [
            'cancellation_reason' => 'Wrong count',
        ]);

        $response->assertRedirect(route('inventory-adjustments.index'));

        $this->assertDatabaseHas('inventory_adjustments', [
            'id' => $adjustment->id,
            'status' => InventoryAdjustment::STATUS_CANCELLED,
            'cancelled_by' => $user->id,
            'cancellation_reason' => 'Wrong count',
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_ADJUSTMENT_CANCEL,
            'reference_no' => $adjustment->adjustment_no,
            'reference_id' => $adjustment->id,
            'quantity_in' => '0.000',
            'quantity_out' => '3.000',
            'unit_cost' => '9.50',
            'remarks' => 'Wrong count',
        ]);
    }

    public function test_posted_adjustment_out_can_be_cancelled_with_reverse_movement(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedBeginningStock($product, '10.000');

        $this->actingAs($user)->post(route('inventory-adjustments.store'), [
            'adjustment_date' => '2026-06-17',
            'adjustment_type' => InventoryAdjustment::TYPE_OUT,
            'remarks' => 'Damaged stock',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '4.000',
                    'unit_cost' => '9.50',
                ],
            ],
        ]);

        $adjustment = InventoryAdjustment::first();

        $response = $this->actingAs($user)->post(route('inventory-adjustments.cancel', $adjustment), [
            'cancellation_reason' => 'Wrong adjustment',
        ]);

        $response->assertRedirect(route('inventory-adjustments.index'));

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_ADJUSTMENT_CANCEL,
            'reference_no' => $adjustment->adjustment_no,
            'reference_id' => $adjustment->id,
            'quantity_in' => '4.000',
            'quantity_out' => '0.000',
            'unit_cost' => '9.50',
            'remarks' => 'Wrong adjustment',
        ]);
    }

    public function test_adjustment_number_increments_per_day(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        foreach (['3.000', '4.000'] as $quantity) {
            $this->actingAs($user)->post(route('inventory-adjustments.store'), [
                'adjustment_date' => '2026-06-17',
                'adjustment_type' => InventoryAdjustment::TYPE_IN,
                'remarks' => 'Found stock',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'unit_cost' => '9.50',
                    ],
                ],
            ]);
        }

        $this->assertDatabaseHas('inventory_adjustments', [
            'adjustment_no' => 'ADJ-20260617-000001',
        ]);
        $this->assertDatabaseHas('inventory_adjustments', [
            'adjustment_no' => 'ADJ-20260617-000002',
        ]);
    }

    private function createProduct(): Product
    {
        $category = Category::create([
            'category_code' => 'ADJ',
            'category_name' => 'Adjustments',
            'status' => Category::STATUS_ACTIVE,
        ]);

        return Product::create([
            'product_code' => 'ADJ-ITEM',
            'product_name' => 'Adjustment Item',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 20,
            'current_cost' => 9.50,
            'status' => Product::STATUS_ACTIVE,
        ]);
    }

    private function seedBeginningStock(Product $product, string $quantity): void
    {
        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'reference_no' => 'BEG-20260617-000001',
            'reference_id' => null,
            'quantity_in' => $quantity,
            'quantity_out' => 0,
            'unit_cost' => '9.50',
            'transaction_date' => '2026-06-17',
            'remarks' => 'Beginning stock',
            'created_by' => null,
        ]);
    }
}
