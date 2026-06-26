<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_inventory_pos_and_reports(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($admin)->get(route('categories.index'))->assertOk();
        $this->actingAs($admin)->get(route('sales.index'))->assertOk();
        $this->actingAs($admin)->get(route('reports.inventory-balance'))->assertOk();
        $this->actingAs($admin)->get(route('settings.edit'))->assertOk();
    }

    public function test_cashier_can_access_pos_but_not_inventory_or_reports(): void
    {
        $cashier = User::factory()->create([
            'role' => User::ROLE_CASHIER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($cashier)->get(route('sales.index'))->assertOk();
        $this->actingAs($cashier)->get(route('categories.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('reports.inventory-balance'))->assertForbidden();
        $this->actingAs($cashier)->get(route('settings.edit'))->assertForbidden();
    }

    public function test_inventory_staff_can_access_inventory_and_reports_but_not_pos(): void
    {
        $inventoryStaff = User::factory()->create([
            'role' => User::ROLE_INVENTORY_STAFF,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($inventoryStaff)->get(route('categories.index'))->assertOk();
        $this->actingAs($inventoryStaff)->get(route('reports.inventory-balance'))->assertOk();
        $this->actingAs($inventoryStaff)->get(route('sales.index'))->assertForbidden();
    }

    public function test_inactive_user_is_redirected_to_login_and_logged_out(): void
    {
        $inactiveUser = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_INACTIVE,
        ]);

        $response = $this->actingAs($inactiveUser)->get(route('dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_authenticate(): void
    {
        $inactiveUser = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_INACTIVE,
        ]);

        $response = $this->post(route('login'), [
            'email' => $inactiveUser->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_shared_permissions_match_user_role(): void
    {
        $cashier = User::factory()->create([
            'role' => User::ROLE_CASHIER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($cashier)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('auth.permissions.manage_pos', true)
                ->where('auth.permissions.manage_inventory', false)
                ->where('auth.permissions.view_reports', false)
                ->where('auth.permissions.manage_settings', false)
            );
    }
}
