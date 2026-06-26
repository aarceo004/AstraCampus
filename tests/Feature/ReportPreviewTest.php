<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_preview_inventory_balance_report(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedMovement($product, InventoryMovement::TYPE_BEGINNING, '10.000', '0.000');

        $response = $this->actingAs($user)->get(route('reports.inventory-balance'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/InventoryBalance')
            ->where('balances.data.0.product_code', 'RPT-ITEM')
            ->where('balances.data.0.current_stock', 10)
            ->where('summary.total_stock', 10)
        );
    }

    public function test_inventory_balance_preview_is_paginated(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'category_code' => 'PAGE',
            'category_name' => 'Pagination',
            'status' => Category::STATUS_ACTIVE,
        ]);

        foreach (range(1, 18) as $index) {
            $product = Product::create([
                'product_code' => 'PAGE-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'product_name' => 'Pagination Item '.$index,
                'category_id' => $category->id,
                'uom' => 'PCS',
                'selling_price' => 10,
                'current_cost' => 5,
                'status' => Product::STATUS_ACTIVE,
            ]);

            $this->seedMovement($product, InventoryMovement::TYPE_BEGINNING, '1.000', '0.000');
        }

        $response = $this->actingAs($user)->get(route('reports.inventory-balance'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/InventoryBalance')
            ->has('balances.data', 15)
            ->where('balances.total', 18)
            ->where('summary.total_stock', 18)
        );
    }

    public function test_authenticated_user_can_open_inventory_balance_printout(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedMovement($product, InventoryMovement::TYPE_BEGINNING, '10.000', '0.000');

        $response = $this->actingAs($user)->get(route('reports.inventory-balance.print'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/Print')
            ->where('report.type', 'inventory-balance')
            ->where('report.rows.0.product_code', 'RPT-ITEM')
        );
    }

    public function test_authenticated_user_can_export_inventory_balance_to_excel_and_pdf(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();
        $this->setStoreHeader();

        $this->seedMovement($product, InventoryMovement::TYPE_BEGINNING, '10.000', '0.000');

        $excel = $this->actingAs($user)->get(route('reports.inventory-balance.excel'));

        $excel->assertOk();
        $excel->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->assertStringContainsString('inventory-balance-report-', $excel->headers->get('content-disposition'));
        $this->assertStringContainsString('Arwin Merchandise', $excel->getContent());
        $this->assertStringContainsString('TIN: 1238288', $excel->getContent());
        $this->assertStringContainsString('RPT-ITEM - Report Item', $excel->getContent());

        $pdf = $this->actingAs($user)->get(route('reports.inventory-balance.pdf'));

        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('inventory-balance-report-', $pdf->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
        $this->assertStringContainsString('Arwin Merchandise', $pdf->getContent());
        $this->assertStringContainsString('TIN: 1238288', $pdf->getContent());
        $this->assertStringContainsString('RPT-ITEM - Report Item', $pdf->getContent());
    }

    public function test_sales_profit_report_uses_captured_sales_item_cost_and_excludes_voided_sales_by_default(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $postedSale = Sale::create([
            'transaction_no' => 'SAL-20260617-000001',
            'transaction_date' => '2026-06-17 10:00:00',
            'total_amount' => '50.00',
            'amount_paid' => '50.00',
            'change_amount' => '0.00',
            'cashier_id' => $user->id,
            'status' => Sale::STATUS_POSTED,
        ]);
        $postedSale->items()->create([
            'product_id' => $product->id,
            'quantity' => '2.000',
            'selling_price' => '25.00',
            'unit_cost' => '10.00',
            'sales_amount' => '50.00',
            'cost_amount' => '20.00',
            'profit_amount' => '30.00',
        ]);

        $voidedSale = Sale::create([
            'transaction_no' => 'SAL-20260617-000002',
            'transaction_date' => '2026-06-17 11:00:00',
            'total_amount' => '25.00',
            'amount_paid' => '25.00',
            'change_amount' => '0.00',
            'cashier_id' => $user->id,
            'status' => Sale::STATUS_VOIDED,
        ]);
        $voidedSale->items()->create([
            'product_id' => $product->id,
            'quantity' => '1.000',
            'selling_price' => '25.00',
            'unit_cost' => '10.00',
            'sales_amount' => '25.00',
            'cost_amount' => '10.00',
            'profit_amount' => '15.00',
        ]);

        $response = $this->actingAs($user)->get(route('reports.sales-profit', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
        ]));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/SalesProfit')
            ->where('rows.data.0.product_code', 'RPT-ITEM')
            ->where('rows.data.0.total_quantity', 2)
            ->where('rows.data.0.sales_amount', '50.00')
            ->where('rows.data.0.cost_amount', '20.00')
            ->where('rows.data.0.profit_amount', '30.00')
            ->where('rows.data.0.profit_percentage', 60)
            ->where('summary.total_sales', 50)
            ->where('summary.total_cost', 20)
            ->where('summary.total_profit', 30)
            ->where('summary.profit_percentage', 60)
        );
    }

    public function test_sales_profit_preview_is_paginated(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'category_code' => 'SALEPAGE',
            'category_name' => 'Sales Pagination',
            'status' => Category::STATUS_ACTIVE,
        ]);

        foreach (range(1, 18) as $index) {
            $product = Product::create([
                'product_code' => 'SALE-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'product_name' => 'Sale Item '.$index,
                'category_id' => $category->id,
                'uom' => 'PCS',
                'selling_price' => 10,
                'current_cost' => 6,
                'status' => Product::STATUS_ACTIVE,
            ]);
            $sale = Sale::create([
                'transaction_no' => 'SAL-PAGE-'.str_pad((string) $index, 6, '0', STR_PAD_LEFT),
                'transaction_date' => '2026-06-17 10:00:00',
                'total_amount' => '10.00',
                'amount_paid' => '10.00',
                'change_amount' => '0.00',
                'cashier_id' => $user->id,
                'status' => Sale::STATUS_POSTED,
            ]);
            $sale->items()->create([
                'product_id' => $product->id,
                'quantity' => '1.000',
                'selling_price' => '10.00',
                'unit_cost' => '6.00',
                'sales_amount' => '10.00',
                'cost_amount' => '6.00',
                'profit_amount' => '4.00',
            ]);
        }

        $response = $this->actingAs($user)->get(route('reports.sales-profit', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
        ]));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/SalesProfit')
            ->has('rows.data', 15)
            ->where('rows.total', 18)
            ->where('summary.total_sales', 180)
            ->where('summary.total_cost', 108)
            ->where('summary.total_profit', 72)
        );
    }

    public function test_authenticated_user_can_open_sales_profit_printout(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $sale = Sale::create([
            'transaction_no' => 'SAL-20260617-000001',
            'transaction_date' => '2026-06-17 10:00:00',
            'total_amount' => '50.00',
            'amount_paid' => '50.00',
            'change_amount' => '0.00',
            'cashier_id' => $user->id,
            'status' => Sale::STATUS_POSTED,
        ]);
        $sale->items()->create([
            'product_id' => $product->id,
            'quantity' => '2.000',
            'selling_price' => '25.00',
            'unit_cost' => '10.00',
            'sales_amount' => '50.00',
            'cost_amount' => '20.00',
            'profit_amount' => '30.00',
        ]);

        $response = $this->actingAs($user)->get(route('reports.sales-profit.print', [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
        ]));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/Print')
            ->where('report.type', 'sales-profit')
            ->where('report.rows.0.profit_amount', '30.00')
            ->where('report.summary.total_sales', 50)
            ->where('report.summary.total_cost', 20)
            ->where('report.summary.total_profit', 30)
        );
    }

    public function test_authenticated_user_can_export_sales_profit_to_excel_and_pdf(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();
        $this->setStoreHeader();

        $sale = Sale::create([
            'transaction_no' => 'SAL-20260617-000001',
            'transaction_date' => '2026-06-17 10:00:00',
            'total_amount' => '50.00',
            'amount_paid' => '50.00',
            'change_amount' => '0.00',
            'cashier_id' => $user->id,
            'status' => Sale::STATUS_POSTED,
        ]);
        $sale->items()->create([
            'product_id' => $product->id,
            'quantity' => '2.000',
            'selling_price' => '25.00',
            'unit_cost' => '10.00',
            'sales_amount' => '50.00',
            'cost_amount' => '20.00',
            'profit_amount' => '30.00',
        ]);

        $query = [
            'date_from' => '2026-06-17',
            'date_to' => '2026-06-17',
        ];

        $excel = $this->actingAs($user)->get(route('reports.sales-profit.excel', $query));

        $excel->assertOk();
        $excel->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->assertStringContainsString('sales-profit-report-', $excel->headers->get('content-disposition'));
        $this->assertStringContainsString('Arwin Merchandise', $excel->getContent());
        $this->assertStringContainsString('RPT-ITEM - Report Item', $excel->getContent());
        $this->assertStringContainsString('Total Profit', $excel->getContent());

        $pdf = $this->actingAs($user)->get(route('reports.sales-profit.pdf', $query));

        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('sales-profit-report-', $pdf->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
        $this->assertStringContainsString('Arwin Merchandise', $pdf->getContent());
        $this->assertStringContainsString('RPT-ITEM - Report Item', $pdf->getContent());
    }

    public function test_authenticated_user_can_preview_and_export_low_stock_report(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();
        $this->setStoreHeader();

        $this->seedMovement($product, InventoryMovement::TYPE_BEGINNING, '3.000', '0.000');

        $response = $this->actingAs($user)->get(route('reports.low-stock', [
            'threshold' => '5',
        ]));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/SimpleReport')
            ->where('report.type', 'low-stock')
            ->where('report.rows.data.0.product', 'RPT-ITEM - Report Item')
            ->where('report.summary.Item Count', '1')
        );

        $excel = $this->actingAs($user)->get(route('reports.low-stock.excel', ['threshold' => '5']));
        $excel->assertOk();
        $this->assertStringContainsString('Low Stock Report', $excel->getContent());
        $this->assertStringContainsString('Arwin Merchandise', $excel->getContent());
        $this->assertStringContainsString('RPT-ITEM - Report Item', $excel->getContent());

        $pdf = $this->actingAs($user)->get(route('reports.low-stock.pdf', ['threshold' => '5']));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
        $this->assertStringContainsString('Low Stock Report', $pdf->getContent());
        $this->assertStringContainsString('RPT-ITEM - Report Item', $pdf->getContent());
    }

    public function test_authenticated_user_can_preview_and_export_out_of_stock_report(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->seedMovement($product, InventoryMovement::TYPE_BEGINNING, '2.000', '0.000');
        $this->seedMovement($product, InventoryMovement::TYPE_SALES, '0.000', '2.000');

        $response = $this->actingAs($user)->get(route('reports.out-of-stock'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/SimpleReport')
            ->where('report.type', 'out-of-stock')
            ->where('report.rows.data.0.product', 'RPT-ITEM - Report Item')
            ->where('report.summary.Item Count', '1')
        );

        $excel = $this->actingAs($user)->get(route('reports.out-of-stock.excel'));
        $excel->assertOk();
        $this->assertStringContainsString('Out of Stock Report', $excel->getContent());
        $this->assertStringContainsString('RPT-ITEM - Report Item', $excel->getContent());
    }

    public function test_authenticated_user_can_preview_and_export_void_sales_report(): void
    {
        $user = User::factory()->create(['name' => 'Cashier One']);
        $voider = User::factory()->create(['name' => 'Supervisor One']);

        Sale::create([
            'transaction_no' => 'SAL-VOID-000001',
            'transaction_date' => '2026-06-17 10:00:00',
            'total_amount' => '50.00',
            'amount_paid' => '50.00',
            'change_amount' => '0.00',
            'cashier_id' => $user->id,
            'status' => Sale::STATUS_VOIDED,
            'voided_by' => $voider->id,
            'voided_at' => '2026-06-17 12:00:00',
            'void_reason' => 'Wrong item',
        ]);

        $query = ['date_from' => '2026-06-17', 'date_to' => '2026-06-17'];
        $response = $this->actingAs($user)->get(route('reports.void-sales', $query));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/SimpleReport')
            ->where('report.type', 'void-sales')
            ->where('report.rows.data.0.transaction_no', 'SAL-VOID-000001')
            ->where('report.rows.data.0.reason', 'Wrong item')
        );

        $pdf = $this->actingAs($user)->get(route('reports.void-sales.pdf', $query));
        $pdf->assertOk();
        $this->assertStringContainsString('Void Sales Report', $pdf->getContent());
        $this->assertStringContainsString('SAL-VOID-000001', $pdf->getContent());
    }

    public function test_authenticated_user_can_preview_and_export_discount_report(): void
    {
        $user = User::factory()->create(['name' => 'Cashier One']);

        Sale::create([
            'transaction_no' => 'SAL-DISC-000001',
            'transaction_date' => '2026-06-17 10:00:00',
            'gross_amount' => '100.00',
            'discount_type' => Sale::DISCOUNT_AMOUNT,
            'discount_value' => '10.00',
            'discount_amount' => '10.00',
            'total_amount' => '90.00',
            'amount_paid' => '100.00',
            'change_amount' => '10.00',
            'cashier_id' => $user->id,
            'status' => Sale::STATUS_POSTED,
        ]);

        $query = ['date_from' => '2026-06-17', 'date_to' => '2026-06-17'];
        $response = $this->actingAs($user)->get(route('reports.discounts', $query));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Reports/SimpleReport')
            ->where('report.type', 'discounts')
            ->where('report.rows.data.0.transaction_no', 'SAL-DISC-000001')
            ->where('report.summary.Total Discount', '10.00')
        );

        $excel = $this->actingAs($user)->get(route('reports.discounts.excel', $query));
        $excel->assertOk();
        $this->assertStringContainsString('Discount Report', $excel->getContent());
        $this->assertStringContainsString('SAL-DISC-000001', $excel->getContent());
    }

    private function createProduct(): Product
    {
        $category = Category::create([
            'category_code' => 'RPT',
            'category_name' => 'Reports',
            'status' => Category::STATUS_ACTIVE,
        ]);

        return Product::create([
            'product_code' => 'RPT-ITEM',
            'product_name' => 'Report Item',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 25,
            'current_cost' => 10,
            'status' => Product::STATUS_ACTIVE,
        ]);
    }

    private function seedMovement(
        Product $product,
        string $type,
        string $quantityIn,
        string $quantityOut,
        string $date = '2026-06-17',
    ): void {
        InventoryMovement::create([
            'product_id' => $product->id,
            'transaction_type' => $type,
            'reference_no' => $type.'-REF',
            'reference_id' => null,
            'quantity_in' => $quantityIn,
            'quantity_out' => $quantityOut,
            'unit_cost' => '10.00',
            'transaction_date' => $date,
            'remarks' => 'Report seed',
            'created_by' => null,
        ]);
    }

    private function setStoreHeader(): void
    {
        foreach ([
            'store_name' => 'Arwin Merchandise',
            'store_address' => 'Blk 2 Lot 5-C Westdrive Marikina Heights',
            'store_contact_no' => '09171232239',
            'store_tin' => '1238288',
            'report_show_company_header' => '1',
        ] as $key => $value) {
            AppSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
