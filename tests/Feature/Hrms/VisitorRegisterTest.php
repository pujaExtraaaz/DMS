<?php

namespace Tests\Feature\Hrms;

use App\Domains\Hrms\Models\VisitorRegister;
use App\Domains\Organization\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VisitorRegisterTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'visitor_register.view',
            'visitor_register.create',
            'visitor_register.edit',
            'visitor_register.delete',
            'visitor_register.manage',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->company = Company::create([
            'name' => 'Visit Co',
            'legal_name' => 'Visit Co Ltd',
            'code' => 'VIS',
            'is_active' => true,
        ]);

        $role = Role::firstOrCreate(['name' => 'visitor-tester', 'guard_name' => 'web']);
        $role->syncPermissions([
            'visitor_register.view',
            'visitor_register.create',
            'visitor_register.edit',
            'visitor_register.delete',
            'visitor_register.manage',
        ]);

        $this->user = User::factory()->create(['company_id' => $this->company->id]);
        $this->user->assignRole($role);
    }

    public function test_create_visitor_and_update_time_out(): void
    {
        $store = $this->actingAs($this->user)->post(route('hrms.visitor-register.store'), [
            'visitor_name' => 'Ravi Kumar',
            'mobile' => '9876543210',
            'visit_date' => now()->toDateString(),
            'time_in' => '10:00',
            'reason' => 'Meeting',
            'person_to_meet' => 'Admin',
        ]);

        $store->assertRedirect(route('hrms.visitor-register.index'));
        $visitor = VisitorRegister::first();
        $this->assertNotNull($visitor);
        $this->assertNotEmpty($visitor->visitor_number);
        $this->assertNull($visitor->time_out);

        $this->actingAs($this->user)->put(route('hrms.visitor-register.update', $visitor), [
            'visitor_name' => 'Ravi Kumar',
            'mobile' => '9876543210',
            'visit_date' => now()->toDateString(),
            'time_in' => '10:00',
            'time_out' => '11:30',
            'reason' => 'Meeting',
            'person_to_meet' => 'Admin',
        ])->assertRedirect();

        $this->assertSame('11:30', substr((string) $visitor->fresh()->time_out, 0, 5));
    }

    public function test_rejects_time_out_before_time_in(): void
    {
        $response = $this->actingAs($this->user)->from(route('hrms.visitor-register.create'))
            ->post(route('hrms.visitor-register.store'), [
                'visitor_name' => 'Bad Time',
                'mobile' => '9000000000',
                'visit_date' => now()->toDateString(),
                'time_in' => '14:00',
                'time_out' => '13:00',
                'reason' => 'Visit',
            ]);

        $response->assertSessionHasErrors('time_out');
        $this->assertSame(0, VisitorRegister::count());
    }

    public function test_search_and_filters_persist_on_show_back_links(): void
    {
        $visitor = VisitorRegister::create([
            'company_id' => $this->company->id,
            'visitor_number' => 'VIS-TEST-001',
            'visitor_name' => 'Searchable Guest',
            'mobile' => '9123456780',
            'visit_date' => now()->toDateString(),
            'time_in' => '09:15:00',
            'reason' => 'Delivery',
            'created_by' => $this->user->id,
        ]);

        $query = [
            'search' => 'Searchable',
            'date_from' => now()->toDateString(),
            'page' => 1,
        ];

        $this->actingAs($this->user)
            ->get(route('hrms.visitor-register.index', $query))
            ->assertOk()
            ->assertSee('Searchable Guest');

        $this->actingAs($this->user)
            ->get(route('hrms.visitor-register.show', array_merge(['visitor_register' => $visitor], $query)))
            ->assertOk()
            ->assertSee('search=Searchable');
    }
}
