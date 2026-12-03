<?php

namespace Tests\Feature\Users;

use App\Models\User;
use App\Support\DmsPermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_and_soft_delete_a_user(): void
    {
        $super = User::factory()->create();
        $super->assignRole(Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']));
        Role::firstOrCreate(['name' => 'salesperson', 'guard_name' => 'web']);

        $response = $this->actingAs($super)->post('/users', [
            'form' => 'create',
            'name' => 'New Cashier',
            'phone' => '9876543210',
            'email' => 'cashier@example.com',
            'role' => 'salesperson',
            'password' => 'secret123',
            'permissions' => ['orders.view', 'orders.create'],
        ]);

        $response->assertRedirect();

        $created = User::where('email', 'cashier@example.com')->first();
        $this->assertNotNull($created);
        $this->assertSame('9876543210', $created->phone);
        $this->assertNull($created->avatar);
        $this->assertTrue($created->hasRole('salesperson'));
        $this->assertTrue($created->hasDirectPermission('orders.view'));

        $this->actingAs($super)->delete('/users/'.$created->id)->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $created->id]);
        $this->assertNull(User::where('email', 'cashier@example.com')->first());
    }

    public function test_client_admin_can_edit_name_email_and_role_but_cannot_create_users(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'client-admin', 'guard_name' => 'web']));
        Role::firstOrCreate(['name' => 'salesperson', 'guard_name' => 'web']);
        $warehouse = Role::firstOrCreate(['name' => 'warehouse', 'guard_name' => 'web']);

        $target = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'phone' => '9876543210',
        ]);
        $target->assignRole('salesperson');

        Permission::firstOrCreate(['name' => 'orders.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => DmsPermissionCatalog::ADMIN_ACCESS, 'guard_name' => 'web']);

        $this->actingAs($admin)->post('/users', [
            'name' => 'Blocked',
            'phone' => '9999999999',
            'email' => 'blocked@example.com',
            'role' => 'salesperson',
            'password' => 'secret123',
            'permissions' => ['orders.view'],
        ])->assertForbidden();

        $this->actingAs($admin)->put('/users/'.$target->id, [
            'name' => 'New Name',
            'email' => 'new@example.com',
            'phone' => $target->phone,
            'role' => $warehouse->name,
            'permissions' => ['orders.view'],
        ])->assertRedirect();

        $target->refresh();
        $this->assertSame('New Name', $target->name);
        $this->assertSame('new@example.com', $target->email);
        $this->assertTrue($target->hasRole('warehouse'));
    }

    public function test_users_page_includes_select_all_for_permissions(): void
    {
        $super = User::factory()->create();
        $super->assignRole(Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']));

        $this->actingAs($super)
            ->get('/users')
            ->assertOk()
            ->assertSee('Select all')
            ->assertSee('Add User');
    }

    public function test_client_admin_cannot_promote_user_to_admin_level_role(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'client-admin', 'guard_name' => 'web']));
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'salesperson', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'orders.view', 'guard_name' => 'web']);

        $target = User::factory()->create();
        $target->assignRole('salesperson');
        $target->givePermissionTo('orders.view');

        $this->actingAs($admin)->put('/users/'.$target->id, [
            'name' => $target->name,
            'email' => $target->email,
            'phone' => $target->phone ?? '9876543210',
            'role' => 'client-admin',
            'permissions' => ['orders.view'],
        ])->assertForbidden();

        $this->actingAs($admin)->put('/users/'.$target->id, [
            'name' => $target->name,
            'email' => $target->email,
            'phone' => $target->phone ?? '9876543210',
            'role' => 'super-admin',
            'permissions' => ['orders.view'],
        ])->assertForbidden();

        $target->refresh();
        $this->assertTrue($target->hasRole('salesperson'));
        $this->assertFalse($target->hasRole('client-admin'));
        $this->assertFalse($target->hasRole('super-admin'));
    }

    public function test_client_admin_cannot_grant_admin_access_toggle(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'client-admin', 'guard_name' => 'web']));
        Role::firstOrCreate(['name' => 'salesperson', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'orders.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => DmsPermissionCatalog::ADMIN_ACCESS, 'guard_name' => 'web']);

        $target = User::factory()->create();
        $target->assignRole('salesperson');
        $target->givePermissionTo('orders.view');

        $this->actingAs($admin)->put('/users/'.$target->id, [
            'name' => $target->name,
            'email' => $target->email,
            'phone' => $target->phone ?? '9876543210',
            'role' => 'salesperson',
            'permissions' => ['orders.view'],
            'admin_access' => '1',
        ])->assertRedirect();

        $target->refresh();
        $this->assertFalse($target->hasDirectPermission(DmsPermissionCatalog::ADMIN_ACCESS));
        $this->assertFalse($target->hasAdminAccess());
    }

    public function test_super_admin_can_assign_client_admin_role(): void
    {
        $super = User::factory()->create();
        $super->assignRole(Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']));
        Role::firstOrCreate(['name' => 'client-admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'salesperson', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => DmsPermissionCatalog::ADMIN_ACCESS, 'guard_name' => 'web']);

        $target = User::factory()->create();
        $target->assignRole('salesperson');

        $this->actingAs($super)->put('/users/'.$target->id, [
            'name' => $target->name,
            'email' => $target->email,
            'phone' => $target->phone ?? '9876543210',
            'role' => 'client-admin',
            'permissions' => [],
            'admin_access' => '1',
        ])->assertRedirect();

        $target->refresh();
        $this->assertTrue($target->hasRole('client-admin'));
        $this->assertTrue($target->hasAdminAccess());
    }

    public function test_client_admin_cannot_edit_another_client_admin(): void
    {
        Role::firstOrCreate(['name' => 'client-admin', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('client-admin');

        $peer = User::factory()->create([
            'name' => 'Peer Admin',
            'email' => 'peer@example.com',
            'phone' => '9123456780',
        ]);
        $peer->assignRole('client-admin');

        $this->actingAs($admin)->put('/users/'.$peer->id, [
            'name' => 'Hacked Name',
            'email' => $peer->email,
            'phone' => $peer->phone,
            'role' => 'client-admin',
            'permissions' => [],
        ])->assertForbidden();

        $peer->refresh();
        $this->assertSame('Peer Admin', $peer->name);
    }

    public function test_client_admin_users_page_hides_admin_level_roles(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'client-admin', 'guard_name' => 'web']));
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'salesperson', 'guard_name' => 'web']);

        $html = $this->actingAs($admin)->get('/users')->assertOk()->getContent();

        $this->assertStringContainsString('value="salesperson"', $html);
        $this->assertStringNotContainsString('value="super-admin"', $html);
        $this->assertStringNotContainsString('value="client-admin"', $html);
        $this->assertStringContainsString('Only a Super Admin can assign Client Admin or Super Admin', $html);
    }
}
