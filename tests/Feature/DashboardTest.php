<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_dashboard_sales_and_inventory_snapshot(): void
    {
        Carbon::setTestNow('2026-06-17 10:00:00');

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);
        $product = $this->createProduct(['current_cost' => 25]);

        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => InventoryMovement::TYPE_BEGINNING,
            'reference_no' => 'BEG-20260617-000001',
            'quantity_in' => 4,
            'quantity_out' => 0,
            'unit_cost' => 25,
            'transaction_date' => now(),
            'created_by' => $admin->id,
        ]);

        Sale::create([
            'transaction_no' => 'POS-20260617-000001',
            'transaction_date' => now(),
            'total_amount' => 150,
            'amount_paid' => 200,
            'change_amount' => 50,
            'cashier_id' => $admin->id,
            'status' => Sale::STATUS_POSTED,
        ]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('asOfDate', '2026-06-17')
                ->where('salesSummary.total_sales', 150)
                ->where('salesSummary.transaction_count', 1)
                ->where('inventorySummary.inventory_value', 100)
                ->where('inventorySummary.low_stock_count', 1)
                ->has('recentSales', 1)
                ->has('recentMovements', 1)
            );
    }

    public function test_cashier_dashboard_hides_inventory_snapshot(): void
    {
        $cashier = User::factory()->create([
            'role' => User::ROLE_CASHIER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($cashier)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('salesSummary.transaction_count', 0)
                ->where('inventorySummary', null)
                ->where('recentMovements', [])
            );
    }

    public function test_inventory_staff_dashboard_hides_sales_snapshot(): void
    {
        $inventoryStaff = User::factory()->create([
            'role' => User::ROLE_INVENTORY_STAFF,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($inventoryStaff)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('salesSummary', null)
                ->where('recentSales', [])
                ->where('inventorySummary.active_products', 0)
            );
    }

    private function createProduct(array $overrides = []): Product
    {
        $category = Category::create([
            'category_code' => 'GEN',
            'category_name' => 'General',
            'status' => 'Active',
        ]);

        return Product::create(array_merge([
            'product_code' => 'ITEM-001',
            'barcode' => '10001',
            'product_name' => 'Sample Item',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 50,
            'current_cost' => 20,
            'status' => Product::STATUS_ACTIVE,
        ], $overrides));
    }
}
