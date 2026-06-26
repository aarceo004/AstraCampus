<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_sales(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('sales.index'));

        $response->assertOk();
    }

    public function test_authenticated_user_can_view_sales_receipt(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedBeginningStock($product, '10.000');

        $this->actingAs($user)->post(route('sales.store'), [
            'amount_paid' => '100.00',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '2.000',
                ],
            ],
        ]);

        $response = $this->actingAs($user)->get(route('sales.receipt', Sale::first()));

        $response->assertOk();
    }

    public function test_sales_list_can_be_filtered_by_transaction_date_range(): void
    {
        $user = User::factory()->create();

        Sale::create([
            'transaction_no' => 'SAL-20260615-000001',
            'transaction_date' => '2026-06-15 09:00:00',
            'total_amount' => 25,
            'amount_paid' => 25,
            'change_amount' => 0,
            'cashier_id' => $user->id,
            'status' => Sale::STATUS_POSTED,
        ]);

        Sale::create([
            'transaction_no' => 'SAL-20260617-000001',
            'transaction_date' => '2026-06-17 09:00:00',
            'total_amount' => 25,
            'amount_paid' => 25,
            'change_amount' => 0,
            'cashier_id' => $user->id,
            'status' => Sale::STATUS_POSTED,
        ]);

        $this->actingAs($user)->get(route('sales.index', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
        ]))->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('sales.data', 1)
                ->where('filters.date_from', '2026-06-17')
                ->where('filters.date_to', '2026-06-17')
            );
    }

    public function test_sales_list_can_be_sorted_by_total_amount(): void
    {
        $user = User::factory()->create();

        foreach ([50, 25] as $index => $amount) {
            Sale::create([
                'transaction_no' => 'SAL-20260617-00000'.($index + 1),
                'transaction_date' => '2026-06-17 09:00:00',
                'total_amount' => $amount,
                'amount_paid' => $amount,
                'change_amount' => 0,
                'cashier_id' => $user->id,
                'status' => Sale::STATUS_POSTED,
            ]);
        }

        $this->actingAs($user)->get(route('sales.index', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
            'sort' => 'total_amount',
            'direction' => 'asc',
        ]))->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('sales.data.0.total_amount', '25.00')
                ->where('filters.sort', 'total_amount')
                ->where('filters.direction', 'asc')
            );
    }

    public function test_authenticated_user_can_post_sale_when_stock_and_payment_are_sufficient(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedBeginningStock($product, '10.000');

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'amount_paid' => '100.00',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '2.000',
                ],
            ],
        ]);

        $sale = Sale::first();

        $response->assertRedirect(route('sales.receipt', $sale));

        $this->assertStringStartsWith('SAL-', $sale->transaction_no);
        $this->assertSame(Sale::STATUS_POSTED, $sale->status);
        $this->assertSame('50.00', $sale->gross_amount);
        $this->assertSame(Sale::DISCOUNT_NONE, $sale->discount_type);
        $this->assertSame('0.00', $sale->discount_amount);
        $this->assertSame('50.00', $sale->total_amount);
        $this->assertSame('100.00', $sale->amount_paid);
        $this->assertSame('50.00', $sale->change_amount);

        $this->assertDatabaseHas('sales_items', [
            'sales_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => '2.000',
            'selling_price' => '25.00',
            'unit_cost' => '9.50',
            'sales_amount' => '50.00',
            'cost_amount' => '19.00',
            'profit_amount' => '31.00',
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_SALES,
            'reference_no' => $sale->transaction_no,
            'reference_id' => $sale->id,
            'quantity_in' => '0.000',
            'quantity_out' => '2.000',
            'unit_cost' => '9.50',
        ]);
    }

    public function test_authenticated_user_can_post_sale_with_amount_discount(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedBeginningStock($product, '10.000');

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'amount_paid' => '100.00',
            'discount_type' => Sale::DISCOUNT_AMOUNT,
            'discount_value' => '10.00',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '2.000',
                ],
            ],
        ]);

        $sale = Sale::first();

        $response->assertRedirect(route('sales.receipt', $sale));

        $this->assertSame('50.00', $sale->gross_amount);
        $this->assertSame(Sale::DISCOUNT_AMOUNT, $sale->discount_type);
        $this->assertSame('10.00', $sale->discount_value);
        $this->assertSame('10.00', $sale->discount_amount);
        $this->assertSame('40.00', $sale->total_amount);
        $this->assertSame('60.00', $sale->change_amount);

        $this->assertDatabaseHas('sales_items', [
            'sales_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => '2.000',
            'selling_price' => '25.00',
            'sales_amount' => '40.00',
            'cost_amount' => '19.00',
            'profit_amount' => '21.00',
        ]);
    }

    public function test_authenticated_user_can_post_sale_with_percent_discount(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedBeginningStock($product, '10.000');

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'amount_paid' => '50.00',
            'discount_type' => Sale::DISCOUNT_PERCENT,
            'discount_value' => '20.00',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '2.000',
                ],
            ],
        ]);

        $sale = Sale::first();

        $response->assertRedirect(route('sales.receipt', $sale));
        $this->assertSame('50.00', $sale->gross_amount);
        $this->assertSame(Sale::DISCOUNT_PERCENT, $sale->discount_type);
        $this->assertSame('20.00', $sale->discount_value);
        $this->assertSame('10.00', $sale->discount_amount);
        $this->assertSame('40.00', $sale->total_amount);
    }

    public function test_sale_is_blocked_when_stock_is_insufficient(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedBeginningStock($product, '1.000');

        $response = $this->actingAs($user)->from(route('sales.create'))->post(route('sales.store'), [
            'amount_paid' => '100.00',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '2.000',
                ],
            ],
        ]);

        $response->assertRedirect(route('sales.create'));
        $response->assertSessionHasErrors('items');

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseMissing('inventory_movements', [
            'transaction_type' => InventoryMovement::TYPE_SALES,
        ]);
    }

    public function test_sale_stock_validation_uses_total_quantity_for_duplicate_product_lines(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedBeginningStock($product, '3.000');

        $response = $this->actingAs($user)->from(route('sales.create'))->post(route('sales.store'), [
            'amount_paid' => '200.00',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '2.000',
                ],
                [
                    'product_id' => $product->id,
                    'quantity' => '2.000',
                ],
            ],
        ]);

        $response->assertRedirect(route('sales.create'));
        $response->assertSessionHasErrors('items');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_sale_is_blocked_when_payment_is_insufficient(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedBeginningStock($product, '10.000');

        $response = $this->actingAs($user)->from(route('sales.create'))->post(route('sales.store'), [
            'amount_paid' => '20.00',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '2.000',
                ],
            ],
        ]);

        $response->assertRedirect(route('sales.create'));
        $response->assertSessionHasErrors('amount_paid');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_posted_sale_can_be_voided_with_reverse_movement_without_deleting_original_sale(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedBeginningStock($product, '10.000');

        $this->actingAs($user)->post(route('sales.store'), [
            'amount_paid' => '100.00',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => '2.000',
                ],
            ],
        ]);

        $sale = Sale::first();

        $response = $this->actingAs($user)->post(route('sales.void', $sale), [
            'void_reason' => 'Wrong item',
        ]);

        $response->assertRedirect(route('sales.index'));

        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'transaction_no' => $sale->transaction_no,
            'status' => Sale::STATUS_VOIDED,
            'voided_by' => $user->id,
            'void_reason' => 'Wrong item',
        ]);

        $this->assertDatabaseHas('sales_items', [
            'sales_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => '2.000',
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_SALES_VOID,
            'reference_no' => $sale->transaction_no,
            'reference_id' => $sale->id,
            'quantity_in' => '2.000',
            'quantity_out' => '0.000',
            'unit_cost' => '9.50',
            'remarks' => 'Wrong item',
        ]);
    }

    private function createProduct(): Product
    {
        $category = Category::create([
            'category_code' => 'POS',
            'category_name' => 'POS',
            'status' => Category::STATUS_ACTIVE,
        ]);

        return Product::create([
            'product_code' => 'POS-ITEM',
            'product_name' => 'POS Item',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 25,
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
