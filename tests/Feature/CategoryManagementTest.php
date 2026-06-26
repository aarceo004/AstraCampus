<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_categories(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('categories.index'));

        $response->assertOk();
    }

    public function test_authenticated_user_can_create_category(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('categories.store'), [
            'category_code' => 'DRINKS',
            'category_name' => 'Drinks',
            'status' => Category::STATUS_ACTIVE,
            'remarks' => 'Beverage items',
        ]);

        $response->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'category_code' => 'DRINKS',
            'category_name' => 'Drinks',
            'status' => Category::STATUS_ACTIVE,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);
    }

    public function test_authenticated_user_can_quick_create_category_for_product_form(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('categories.quick-store'), [
            'category_code' => 'CAN',
            'category_name' => 'Canned Goods',
            'status' => Category::STATUS_ACTIVE,
            'remarks' => 'Quick add',
        ]);

        $response->assertCreated()
            ->assertJsonPath('category.category_code', 'CAN')
            ->assertJsonPath('category.category_name', 'Canned Goods');

        $this->assertDatabaseHas('categories', [
            'category_code' => 'CAN',
            'category_name' => 'Canned Goods',
            'status' => Category::STATUS_ACTIVE,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);
    }

    public function test_quick_category_create_validates_duplicate_code(): void
    {
        $user = User::factory()->create();
        Category::create([
            'category_code' => 'CAN',
            'category_name' => 'Canned Goods',
            'status' => Category::STATUS_ACTIVE,
        ]);

        $this->actingAs($user)->postJson(route('categories.quick-store'), [
            'category_code' => 'CAN',
            'category_name' => 'Canned Goods 2',
            'status' => Category::STATUS_ACTIVE,
            'remarks' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('category_code');
    }

    public function test_authenticated_user_can_update_category(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'category_code' => 'SNACKS',
            'category_name' => 'Snacks',
            'status' => Category::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($user)->put(route('categories.update', $category), [
            'category_code' => 'SNACKS',
            'category_name' => 'Packaged Snacks',
            'status' => Category::STATUS_INACTIVE,
            'remarks' => 'Temporarily inactive',
        ]);

        $response->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'category_name' => 'Packaged Snacks',
            'status' => Category::STATUS_INACTIVE,
            'updated_by' => $user->id,
        ]);
    }
}
