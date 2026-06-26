<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use App\Services\TransactionNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SettingsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_update_settings(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($admin)->get(route('settings.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('settings.store_name', 'StoreWise')
                ->where('settings.prefix_sales', 'SAL')
            );

        $this->actingAs($admin)->patch(route('settings.update'), $this->validPayload([
            'store_name' => 'Demo Mart',
            'prefix_sales' => 'POS',
            'report_default_date_range' => 'custom_days',
            'report_custom_days' => 14,
            'pos_allow_manual_line' => false,
        ]))->assertRedirect(route('settings.edit'));

        $this->assertDatabaseHas('app_settings', [
            'key' => 'store_name',
            'value' => 'Demo Mart',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'prefix_sales',
            'value' => 'POS',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'pos_allow_manual_line',
            'value' => '0',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'report_custom_days',
            'value' => '14',
        ]);
    }

    public function test_transaction_number_prefix_uses_settings(): void
    {
        AppSetting::create([
            'key' => 'prefix_sales',
            'value' => 'POS',
        ]);

        $number = app(TransactionNumberService::class)
            ->nextSalesNo(Carbon::parse('2026-06-18'));

        $this->assertSame('POS-20260618-000001', $number);
    }

    public function test_store_name_setting_is_shared_with_main_layout(): void
    {
        AppSetting::create([
            'key' => 'store_name',
            'value' => 'Demo Mart',
        ]);
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('app_settings.store_name', 'Demo Mart')
            );
    }

    public function test_legacy_costing_method_label_is_normalized_for_settings_screen(): void
    {
        AppSetting::create([
            'key' => 'inventory_costing_method',
            'value' => 'Latest receiving cost',
        ]);
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($admin)->get(route('settings.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('settings.inventory_costing_method', 'latest_receiving_cost')
            );
    }

    public function test_default_date_range_setting_is_used_by_transaction_lists(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-18 10:00:00'));
        AppSetting::create([
            'key' => 'report_default_date_range',
            'value' => 'last_7_days',
        ]);
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);

        foreach ([
            route('sales.index'),
            route('receiving.index'),
            route('inventory-adjustments.index'),
            route('inventory-movements.index'),
            route('beginning-inventory.index'),
            route('reports.sales-profit'),
        ] as $url) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertInertia(fn ($page) => $page
                    ->where('filters.date_from', '2026-06-12')
                    ->where('filters.date_to', '2026-06-18')
                );
        }

        Carbon::setTestNow();
    }

    public function test_custom_days_date_range_setting_is_used_by_transaction_lists(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-18 10:00:00'));
        AppSetting::create([
            'key' => 'report_default_date_range',
            'value' => 'custom_days',
        ]);
        AppSetting::create([
            'key' => 'report_custom_days',
            'value' => '10',
        ]);
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($admin)->get(route('sales.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.date_from', '2026-06-09')
                ->where('filters.date_to', '2026-06-18')
            );

        Carbon::setTestNow();
    }

    public function test_rows_per_page_setting_is_used_by_lists(): void
    {
        AppSetting::create([
            'key' => 'report_rows_per_page',
            'value' => '5',
        ]);
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);

        foreach (range(1, 8) as $index) {
            Category::create([
                'category_code' => 'CAT-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'category_name' => 'Category '.$index,
                'status' => Category::STATUS_ACTIVE,
            ]);
        }

        $this->actingAs($admin)->get(route('categories.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('categories.data', 5)
                ->where('categories.per_page', 5)
                ->where('categories.total', 8)
            );
    }

    public function test_rows_per_page_setting_is_used_by_stock_balance(): void
    {
        AppSetting::create([
            'key' => 'report_rows_per_page',
            'value' => '5',
        ]);
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);
        $category = Category::create([
            'category_code' => 'INV',
            'category_name' => 'Inventory',
            'status' => Category::STATUS_ACTIVE,
        ]);

        foreach (range(1, 8) as $index) {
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
                'reference_no' => 'BEG-20260618-'.str_pad((string) $index, 6, '0', STR_PAD_LEFT),
                'quantity_in' => 1,
                'quantity_out' => 0,
                'unit_cost' => 5,
                'transaction_date' => '2026-06-18',
            ]);
        }

        $this->actingAs($admin)->get(route('inventory-balance.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('balances.data', 5)
                ->where('balances.per_page', 5)
                ->where('balances.total', 8)
            );
    }

    private function validPayload(array $overrides = []): array
    {
        return array_replace([
            'store_name' => 'StoreWise',
            'store_address' => '',
            'store_contact_no' => '',
            'store_tin' => '',
            'receipt_header' => 'POS Sales Receipt',
            'receipt_footer' => 'Thank you for your purchase.',
            'receipt_paper_width' => '80mm',
            'receipt_show_store_info' => true,
            'pos_require_confirmation' => true,
            'pos_allow_manual_line' => true,
            'pos_auto_add_barcode' => true,
            'pos_low_stock_threshold' => 5,
            'inventory_allow_negative_stock' => false,
            'inventory_default_uom' => 'PCS',
            'inventory_low_stock_threshold' => 5,
            'inventory_costing_method' => 'latest_receiving_cost',
            'prefix_beginning' => 'BEG',
            'prefix_receiving' => 'REC',
            'prefix_adjustment' => 'ADJ',
            'prefix_sales' => 'SAL',
            'report_default_date_range' => 'today',
            'report_custom_days' => 7,
            'report_rows_per_page' => 15,
            'report_show_company_header' => true,
        ], $overrides);
    }
}
