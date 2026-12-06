<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_only_active_administrators_can_manage_roles(): void
    {
        $admin = User::factory()->administrator()->create();
        $inactiveAdmin = User::factory()->administrator()->create(['is_active' => false]);
        $manager = User::factory()->manager()->create();
        $cashier = User::factory()->cashier()->create();
        $managerRole = Role::findByName('manager', AccessControl::GUARD);
        $adminRole = Role::findByName('administrator', AccessControl::GUARD);

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', Role::class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $managerRole));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $adminRole));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $managerRole));
        $this->assertFalse(Gate::forUser($inactiveAdmin)->allows('viewAny', Role::class));
        $this->assertFalse(Gate::forUser($manager)->allows('viewAny', Role::class));
        $this->assertFalse(Gate::forUser($cashier)->allows('viewAny', Role::class));

        $this->actingAs($manager)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('roles.index'))->assertOk()->assertSee('Roles & permissions');
    }

    public function test_administrator_can_create_assign_update_and_delete_custom_roles(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin);

        $this->get(route('roles.create'))->assertOk()->assertSee('Manage products and stock');

        $this->post(route('roles.store'), [
            'name' => 'Stock Clerk',
            'permissions' => ['inventory.manage'],
        ])->assertRedirect(route('roles.index'))->assertSessionHasNoErrors();

        $clerkRole = Role::findByName('stock-clerk', AccessControl::GUARD);
        $this->assertTrue($clerkRole->hasPermissionTo('inventory.manage'));
        $this->assertFalse($clerkRole->hasPermissionTo('purchases.manage'));

        $this->post(route('staff.store'), [
            'name' => 'Kamal Uddin',
            'email' => 'kamal@example.test',
            'role' => 'stock-clerk',
            'is_active' => '1',
            'password' => 'initial password',
            'password_confirmation' => 'initial password',
        ])->assertRedirect(route('staff.index'))->assertSessionHasNoErrors();

        $clerk = User::where('email', 'kamal@example.test')->sole();
        $this->assertTrue($clerk->hasRole('stock-clerk'));

        $this->actingAs($clerk)->get(route('inventory.create'))->assertOk();
        $this->get(route('purchases.index'))->assertForbidden();

        $this->actingAs($admin)->put(route('roles.update', $clerkRole), [
            'name' => 'Stock Clerk',
            'permissions' => ['inventory.manage', 'profit.view'],
        ])->assertRedirect(route('roles.index'))->assertSessionHasNoErrors();

        $this->assertSame(1, $clerk->fresh()->session_version);
        $this->actingAs($clerk->fresh())->withSession(['staff_session_version' => 1])
            ->get(route('dashboard'))->assertOk()->assertSee('Profit this month');

        $this->actingAs($admin)->withSession(['staff_session_version' => 0])->delete(route('roles.destroy', $clerkRole))
            ->assertSessionHasErrors('role');
        $this->assertDatabaseHas('roles', ['id' => $clerkRole->id]);

        $this->put(route('staff.update', $clerk), [
            'name' => $clerk->name,
            'email' => $clerk->email,
            'role' => 'cashier',
            'is_active' => '1',
        ])->assertRedirect(route('staff.index'));

        $this->delete(route('roles.destroy', $clerkRole))
            ->assertRedirect(route('roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $clerkRole->id]);

        $cashierRole = Role::findByName('cashier', AccessControl::GUARD);
        $this->put(route('roles.update', $cashierRole), [
            'name' => 'cashier',
            'permissions' => ['profit.view'],
        ])->assertRedirect(route('roles.index'));
        $this->get(route('roles.create'))->assertOk();
        $this->assertTrue($cashierRole->fresh()->hasPermissionTo('profit.view'));
    }
}
