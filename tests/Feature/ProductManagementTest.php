<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_products(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('products.index'));

        $response->assertOk();
    }

    public function test_authenticated_user_can_create_product(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'category_code' => 'DRINKS',
            'category_name' => 'Drinks',
            'status' => Category::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($user)->post(route('products.store'), [
            'product_code' => 'COKE-1L',
            'barcode' => '4800012345678',
            'product_name' => 'Coke 1L',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => '75.00',
            'current_cost' => '55.50',
            'status' => Product::STATUS_ACTIVE,
        ]);

        $response->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'product_code' => 'COKE-1L',
            'product_name' => 'Coke 1L',
            'category_id' => $category->id,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);
    }

    public function test_authenticated_user_can_update_product(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'category_code' => 'SNACKS',
            'category_name' => 'Snacks',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $product = Product::create([
            'product_code' => 'CHIPS',
            'product_name' => 'Chips',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 25,
            'current_cost' => 15,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($user)->put(route('products.update', $product), [
            'product_code' => 'CHIPS',
            'barcode' => '12345',
            'product_name' => 'Potato Chips',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => '30.00',
            'current_cost' => '18.00',
            'status' => Product::STATUS_INACTIVE,
        ]);

        $response->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'product_name' => 'Potato Chips',
            'barcode' => '12345',
            'status' => Product::STATUS_INACTIVE,
            'updated_by' => $user->id,
        ]);
    }
}
