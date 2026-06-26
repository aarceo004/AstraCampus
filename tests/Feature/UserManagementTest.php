<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_user_management(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($admin)->get(route('users.index'));

        $response->assertOk();
    }

    public function test_admin_can_create_user(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Cashier One',
            'email' => 'cashier@example.test',
            'username' => 'cashier1',
            'full_name' => 'Cashier One',
            'role' => User::ROLE_CASHIER,
            'status' => User::STATUS_ACTIVE,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('users.index'));

        $user = User::where('email', 'cashier@example.test')->first();

        $this->assertSame(User::ROLE_CASHIER, $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_admin_can_update_user_role_status_and_password(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);
        $managedUser = User::factory()->create([
            'role' => User::ROLE_CASHIER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($admin)->put(route('users.update', $managedUser), [
            'name' => 'Inventory User',
            'email' => $managedUser->email,
            'username' => 'inventory-user',
            'full_name' => 'Inventory User',
            'role' => User::ROLE_INVENTORY_STAFF,
            'status' => User::STATUS_INACTIVE,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect(route('users.index'));

        $managedUser->refresh();

        $this->assertSame(User::ROLE_INVENTORY_STAFF, $managedUser->role);
        $this->assertSame(User::STATUS_INACTIVE, $managedUser->status);
        $this->assertTrue(Hash::check('newpassword123', $managedUser->password));
    }

    public function test_admin_can_update_user_without_changing_password(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);
        $managedUser = User::factory()->create([
            'role' => User::ROLE_CASHIER,
            'status' => User::STATUS_ACTIVE,
        ]);
        $originalPassword = $managedUser->password;

        $response = $this->actingAs($admin)->put(route('users.update', $managedUser), [
            'name' => 'Cashier Updated',
            'email' => $managedUser->email,
            'username' => $managedUser->username,
            'full_name' => 'Cashier Updated',
            'role' => User::ROLE_CASHIER,
            'status' => User::STATUS_ACTIVE,
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertRedirect(route('users.index'));

        $this->assertSame($originalPassword, $managedUser->refresh()->password);
    }

    public function test_admin_cannot_deactivate_own_account_or_remove_own_admin_role(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
        ]);

        $deactivateResponse = $this->actingAs($admin)->from(route('users.edit', $admin))->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'username' => $admin->username,
            'full_name' => $admin->full_name,
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_INACTIVE,
            'password' => '',
            'password_confirmation' => '',
        ]);

        $deactivateResponse->assertRedirect(route('users.edit', $admin));
        $deactivateResponse->assertSessionHasErrors('status');

        $roleResponse = $this->actingAs($admin)->from(route('users.edit', $admin))->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'username' => $admin->username,
            'full_name' => $admin->full_name,
            'role' => User::ROLE_CASHIER,
            'status' => User::STATUS_ACTIVE,
            'password' => '',
            'password_confirmation' => '',
        ]);

        $roleResponse->assertRedirect(route('users.edit', $admin));
        $roleResponse->assertSessionHasErrors('role');
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $cashier = User::factory()->create([
            'role' => User::ROLE_CASHIER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($cashier)->get(route('users.index'))->assertForbidden();
    }
}
