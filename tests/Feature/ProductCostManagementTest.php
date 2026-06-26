<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCostManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_product_costs(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('product-costs.index'));

        $response->assertOk();
    }

    public function test_product_cost_list_can_be_sorted_by_product(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'category_code' => 'SORT',
            'category_name' => 'Sort Items',
            'status' => Category::STATUS_ACTIVE,
        ]);

        foreach (['ZZZ-COST', 'AAA-COST'] as $index => $productCode) {
            $product = Product::create([
                'product_code' => $productCode,
                'product_name' => 'Cost Product '.($index + 1),
                'category_id' => $category->id,
                'uom' => 'PCS',
                'selling_price' => 20,
                'current_cost' => 10 + $index,
                'status' => Product::STATUS_ACTIVE,
            ]);

            ProductCost::create([
                'product_id' => $product->id,
                'cost' => 10 + $index,
                'effective_date' => '2026-06-17',
                'created_by' => $user->id,
            ]);
        }

        $this->actingAs($user)->get(route('product-costs.index', [
            'sort' => 'product',
            'direction' => 'asc',
        ]))->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('costs.data.0.product.product_code', 'AAA-COST')
                ->where('filters.sort', 'product')
                ->where('filters.direction', 'asc')
            );
    }

    public function test_posting_product_cost_creates_history_and_updates_current_cost(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'category_code' => 'DRINKS',
            'category_name' => 'Drinks',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $product = Product::create([
            'product_code' => 'WATER',
            'product_name' => 'Bottled Water',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 20,
            'current_cost' => 10,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($user)->post(route('product-costs.store'), [
            'product_id' => $product->id,
            'cost' => '12.75',
            'effective_date' => '2026-06-16',
            'remarks' => 'Supplier update',
        ]);

        $response->assertRedirect(route('product-costs.index'));

        $this->assertDatabaseHas('product_costs', [
            'product_id' => $product->id,
            'cost' => '12.75',
            'created_by' => $user->id,
        ]);

        $this->assertEquals('2026-06-16', ProductCost::first()->effective_date->toDateString());

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'current_cost' => '12.75',
            'updated_by' => $user->id,
        ]);
    }

    public function test_product_cost_must_be_greater_than_zero(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'category_code' => 'FOOD',
            'category_name' => 'Food',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $product = Product::create([
            'product_code' => 'RICE',
            'product_name' => 'Rice',
            'category_id' => $category->id,
            'uom' => 'KG',
            'selling_price' => 60,
            'current_cost' => 45,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($user)->from(route('product-costs.create'))->post(route('product-costs.store'), [
            'product_id' => $product->id,
            'cost' => '0',
            'effective_date' => '2026-06-16',
        ]);

        $response->assertRedirect(route('product-costs.create'));
        $response->assertSessionHasErrors('cost');
        $this->assertDatabaseCount('product_costs', 0);
    }
}
