<?php

namespace Tests\Feature\PhoneDirectory;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PhoneDirectoryCreateRouteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('super-admin');
    }

    public function test_create_contact_route_is_not_captured_by_show_parameter(): void
    {
        $this->actingAs($this->admin)
            ->get('/phone-directory/contacts/create')
            ->assertOk();
    }

    public function test_underscore_create_url_redirects_to_hyphen_route(): void
    {
        $this->actingAs($this->admin)
            ->get('/phone_directory/contacts/create')
            ->assertRedirect('/phone-directory/contacts/create');
    }
}
