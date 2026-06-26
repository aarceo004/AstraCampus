<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MasterFileImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_import_page_and_download_sample(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('imports.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Imports/Index')
                ->where('profiles.0.key', 'categories')
            );

        $this->actingAs($user)
            ->get(route('imports.sample', 'products'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_product_import_preview_shows_row_errors(): void
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->createWithContent('products.csv', implode("\n", [
            'product_code,barcode,product_name,category_code,uom,selling_price,current_cost,status',
            'ITEM-001,12345,Test Item,MISSING,PCS,25.00,10.00,Active',
        ]));

        $this->actingAs($user)
            ->post(route('imports.preview'), [
                'profile' => 'products',
                'file' => $file,
            ])
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Imports/Index')
                ->where('preview.summary.invalid', 1)
                ->where('preview.rows.0.errors.0', 'category_code does not exist.')
            );
    }

    public function test_category_import_can_be_previewed_and_applied(): void
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->createWithContent('categories.csv', implode("\n", [
            'category_code,category_name,status,remarks',
            'DRINKS,Drinks,ACTIVE,Beverage items',
            'SNACKS,Snacks,active,Packaged food items',
        ]));

        $preview = $this->actingAs($user)
            ->post(route('imports.preview'), [
                'profile' => 'categories',
                'file' => $file,
            ]);

        $preview->assertOk();
        $token = session('master_file_import_preview.token');

        $this->actingAs($user)
            ->post(route('imports.apply'), [
                'profile' => 'categories',
                'token' => $token,
            ])
            ->assertRedirect(route('imports.index'));

        $this->assertDatabaseHas('categories', [
            'category_code' => 'DRINKS',
            'category_name' => 'Drinks',
            'status' => Category::STATUS_ACTIVE,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);
        $this->assertDatabaseHas('categories', [
            'category_code' => 'SNACKS',
            'category_name' => 'Snacks',
        ]);
    }

    public function test_product_cost_import_posts_cost_history_and_updates_current_cost(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'category_code' => 'DRINKS',
            'category_name' => 'Drinks',
            'status' => Category::STATUS_ACTIVE,
        ]);
        Product::create([
            'product_code' => 'ITEM-001',
            'product_name' => 'Test Item',
            'category_id' => $category->id,
            'uom' => 'PCS',
            'selling_price' => 25,
            'current_cost' => 10,
            'status' => Product::STATUS_ACTIVE,
        ]);
        $file = UploadedFile::fake()->createWithContent('costs.csv', implode("\n", [
            'product_code,cost,effective_date,remarks',
            'ITEM-001,12.75,2026-06-17,Supplier update',
        ]));

        $this->actingAs($user)
            ->post(route('imports.preview'), [
                'profile' => 'product-costs',
                'file' => $file,
            ])
            ->assertOk();

        $this->actingAs($user)
            ->post(route('imports.apply'), [
                'profile' => 'product-costs',
                'token' => session('master_file_import_preview.token'),
            ])
            ->assertRedirect(route('imports.index'));

        $this->assertDatabaseHas('product_costs', [
            'cost' => '12.75',
            'created_by' => $user->id,
        ]);
        $this->assertDatabaseHas('products', [
            'product_code' => 'ITEM-001',
            'current_cost' => '12.75',
        ]);
    }
}
