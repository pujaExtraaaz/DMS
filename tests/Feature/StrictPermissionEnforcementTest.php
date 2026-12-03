<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DmsAccess;
use App\Support\DmsPermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StrictPermissionEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    public function test_view_only_user_cannot_create_invoice_via_direct_url(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(['invoices.view', 'sales.view', 'dashboard.view']);

        $this->actingAs($user)
            ->get(route('invoices.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('invoices.store'), [])
            ->assertForbidden();
    }

    public function test_view_only_user_can_open_invoice_index(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(['invoices.view', 'sales.view', 'dashboard.view']);

        $this->actingAs($user)
            ->get(route('invoices.index'))
            ->assertOk();
    }

    public function test_user_without_export_cannot_export_phone_directory(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(['phone_directory.view', 'dashboard.view']);

        $this->actingAs($user)
            ->get(route('phone-directory.export.csv'))
            ->assertForbidden();
    }

    public function test_admin_access_override_allows_all_modules(): void
    {
        $user = User::factory()->create();
        Permission::findOrCreate(DmsPermissionCatalog::ADMIN_ACCESS, 'web');
        $user->givePermissionTo(DmsPermissionCatalog::ADMIN_ACCESS);

        $this->assertTrue(DmsAccess::hasAdminAccess($user));

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('invoices.create'))->assertOk();
        $this->actingAs($user)->get(route('phone-directory.index'))->assertOk();
    }

    public function test_only_super_admin_can_grant_admin_access(): void
    {
        $clientAdmin = User::factory()->create();
        $clientAdmin->assignRole('client-admin');

        $target = User::factory()->create();
        $target->assignRole('salesperson');
        $target->givePermissionTo(['orders.view', 'dashboard.view']);

        $this->actingAs($clientAdmin)
            ->postJson(route('users.permissions.update', $target), [
                'permissions' => ['orders.view'],
                'admin_access' => true,
            ])
            ->assertForbidden();

        $super = User::factory()->create();
        $super->assignRole('super-admin');

        $this->actingAs($super)
            ->postJson(route('users.permissions.update', $target), [
                'permissions' => ['orders.view', 'dashboard.view'],
                'admin_access' => true,
            ])
            ->assertOk()
            ->assertJsonPath('admin_access', true);

        $target->refresh();
        $this->assertTrue($target->hasDirectPermission(DmsPermissionCatalog::ADMIN_ACCESS));
        $this->assertTrue(DmsAccess::hasAdminAccess($target));
    }

    public function test_users_listing_shows_admin_access_status(): void
    {
        $super = User::factory()->create();
        $super->assignRole('super-admin');

        $this->actingAs($super)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Admin Access')
            ->assertSee('Enabled');
    }

    public function test_deny_by_default_without_any_permission(): void
    {
        $user = User::factory()->create();
        $emptyRole = Role::findOrCreate('no-access', 'web');
        $emptyRole->syncPermissions([]);
        $user->assignRole($emptyRole);
        $user->syncPermissions([]);

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('invoices.index'))->assertForbidden();
        $this->actingAs($user)->get(route('phone-directory.index'))->assertForbidden();
    }

    public function test_catalog_includes_admin_access_and_extended_actions(): void
    {
        $names = DmsPermissionCatalog::names();
        $this->assertContains(DmsPermissionCatalog::ADMIN_ACCESS, $names);
        $this->assertContains('invoices.export', $names);
        $this->assertContains('invoices.print', $names);
        $this->assertContains('orders.approve', $names);
        $this->assertContains('ess.view', $names);
        $this->assertSame(
            ['view', 'create', 'edit', 'delete', 'approve', 'export', 'print'],
            DmsPermissionCatalog::uiActions()
        );
    }
}
