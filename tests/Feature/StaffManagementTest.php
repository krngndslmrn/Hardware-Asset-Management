<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\MaintenanceWorkOrder;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_has_full_permissions_and_staff_has_operational_permissions_only(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $staff = User::factory()->create(['role' => UserRole::Staff]);

        foreach (['manage-assets', 'manage-inventory', 'manage-procurement', 'approve-purchase-requests', 'export-reports', 'delete-assets', 'manage-staff'] as $ability) {
            $this->assertTrue(Gate::forUser($admin)->allows($ability), "Admin should be allowed to {$ability}.");
        }

        foreach (['manage-assets', 'manage-inventory', 'manage-procurement'] as $ability) {
            $this->assertTrue(Gate::forUser($staff)->allows($ability), "Staff should be allowed to {$ability}.");
        }

        foreach (['approve-purchase-requests', 'export-reports', 'delete-assets', 'manage-staff'] as $ability) {
            $this->assertFalse(Gate::forUser($staff)->allows($ability), "Staff should not be allowed to {$ability}.");
        }

    }

    public function test_new_users_default_to_staff_and_the_role_list_has_only_admin_and_staff(): void
    {
        $user = User::query()->create([
            'name' => 'Default Staff',
            'email' => 'default-staff@example.test',
            'password' => 'secret-password',
        ]);

        $this->assertSame(UserRole::Staff, $user->refresh()->role);
        $this->assertSame(['admin', 'staff'], array_map(
            fn (UserRole $role): string => $role->value,
            UserRole::cases(),
        ));
    }

    public function test_guests_and_staff_cannot_manage_staff_accounts(): void
    {
        $this->get(route('staff.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Staff]))
            ->get(route('staff.index'))
            ->assertForbidden();
    }

    public function test_guests_cannot_write_asset_records(): void
    {
        $this->get(route('assets.create'))->assertRedirect(route('login'));
        $this->post(route('assets.store'))->assertRedirect(route('login'));
    }

    public function test_admin_can_create_a_staff_account(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $this->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Staff accounts')
            ->assertSee('Add account');

        $this->get(route('staff.create'))
            ->assertOk()
            ->assertSee('Create account')
            ->assertSee('Admin')
            ->assertSee('Staff')
            ->assertDontSee('Viewer')
            ->assertDontSee('Asset Manager');

        $this->post(route('staff.store'), [
            'name' => 'Taylor Kim',
            'email' => 'taylor@example.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => UserRole::Staff->value,
        ])
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('success', 'Staff account created successfully.');

        $this->assertDatabaseHas('users', [
            'name' => 'Taylor Kim',
            'email' => 'taylor@example.test',
            'role' => UserRole::Staff->value,
        ]);
        $this->assertTrue(Hash::check(
            'secret-password',
            User::query()->where('email', 'taylor@example.test')->value('password'),
        ));
    }

    public function test_admin_can_update_and_delete_a_staff_account(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin);

        $this->get(route('staff.edit', $staff))
            ->assertOk()
            ->assertSee('Edit account');

        $this->put(route('staff.update', $staff), [
            'name' => 'Taylor Updated',
            'email' => $staff->email,
            'role' => UserRole::Staff->value,
            'password' => '',
            'password_confirmation' => '',
        ])
            ->assertRedirect(route('staff.index'));

        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'name' => 'Taylor Updated',
            'role' => UserRole::Staff->value,
        ]);

        $this->delete(route('staff.destroy', $staff))
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('success', 'Staff account deleted successfully.');

        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
    }

    public function test_staff_can_create_and_update_assets_but_cannot_delete_them(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $this->actingAs($staff);

        $this->post(route('assets.store'), [
            'name' => 'Crew generator',
            'asset_type' => 'Generator',
            'purchase_value' => '85000.00',
            'condition' => 'good',
        ])->assertRedirect(route('assets.index'));

        $asset = Asset::query()->firstOrFail();
        $this->put(route('assets.update', $asset), [
            'name' => 'Updated crew generator',
            'asset_type' => 'Generator',
            'purchase_value' => '85000.00',
        ])->assertRedirect(route('assets.index'));

        $this->delete(route('assets.destroy', $asset))->assertForbidden();
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'Updated crew generator',
        ]);
    }

    public function test_admin_cannot_delete_themselves_or_remove_their_own_admin_role(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->put(route('staff.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => UserRole::Staff->value,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('staff.edit', $admin))
            ->assertSessionHasErrors('role');

        $this->delete(route('staff.destroy', $admin))
            ->assertRedirect(route('staff.index'))
            ->assertSessionHasErrors('staff');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => UserRole::Admin->value,
        ]);
    }

    public function test_admin_cannot_delete_an_account_assigned_to_a_maintenance_work_order(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        MaintenanceWorkOrder::factory()->create(['assigned_to' => $staff->id]);

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->delete(route('staff.destroy', $staff))
            ->assertRedirect(route('staff.index'))
            ->assertSessionHasErrors('staff');

        $this->assertModelExists($staff);
    }
}
