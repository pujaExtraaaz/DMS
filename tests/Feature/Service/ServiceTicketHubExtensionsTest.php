<?php

namespace Tests\Feature\Service;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Organization\Models\Company;
use App\Domains\Service\Models\ServiceMaterialReturn;
use App\Domains\Service\Models\ServicePmChecklist;
use App\Domains\Service\Models\ServiceReplacement;
use App\Domains\Service\Models\ServiceTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServiceTicketHubExtensionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Company $company;

    protected ServiceTicket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['service-support.view', 'service-support.manage', 'service-support.create', 'service-support.edit'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->givePermissionTo(['service-support.view', 'service-support.manage', 'service-support.create', 'service-support.edit']);

        $this->company = Company::create(['name' => 'Service Co', 'code' => 'SRV', 'is_active' => true]);
        $this->user = User::factory()->create(['company_id' => $this->company->id]);
        $this->user->assignRole($role);

        $type = CustomerType::create(['name' => 'Retail', 'code' => 'RET', 'is_active' => true]);
        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $type->id,
            'name' => 'Service Customer',
            'code' => 'SC-01',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'is_active' => true,
        ]);

        $this->ticket = ServiceTicket::create([
            'ticket_no' => 'SRV-TEST-001',
            'company_id' => $this->company->id,
            'request_type' => 'pm',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'status' => 'new',
            'created_by' => $this->user->id,
        ]);
    }

    public function test_pm_checklist_replacement_and_mrn_save_and_print(): void
    {
        $this->actingAs($this->user)
            ->post(route('service.tickets.pm-checklist.store', $this->ticket), [
                'items' => [
                    ['checklist_item' => 'Clean filters', 'is_ok' => 1, 'remarks' => 'Done'],
                    ['checklist_item' => 'Check voltage', 'is_ok' => 0, 'remarks' => 'Needs part'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(2, ServicePmChecklist::query()->where('service_ticket_id', $this->ticket->id)->count());

        $this->actingAs($this->user)
            ->post(route('service.tickets.replacements.store', $this->ticket), [
                'reason' => 'Board failure under warranty',
                'serial_no' => 'SN-100',
            ])
            ->assertRedirect();

        $replacement = ServiceReplacement::query()->where('service_ticket_id', $this->ticket->id)->first();
        $this->assertNotNull($replacement);
        $this->assertSame('submitted', $replacement->status);

        $this->actingAs($this->user)
            ->get(route('service.tickets.replacements.print', [$this->ticket, $replacement]))
            ->assertOk();

        $this->actingAs($this->user)
            ->post(route('service.tickets.material-returns.store', $this->ticket), [
                'quantity' => 1,
                'reason' => 'Unused spare return',
                'serial_no' => 'SN-100',
            ])
            ->assertRedirect();

        $mrn = ServiceMaterialReturn::query()->where('service_ticket_id', $this->ticket->id)->first();
        $this->assertNotNull($mrn);

        $this->actingAs($this->user)
            ->get(route('service.tickets.material-returns.print', [$this->ticket, $mrn]))
            ->assertOk();

        $this->actingAs($this->user)
            ->get(route('service.tickets.show', $this->ticket))
            ->assertOk()
            ->assertSee('Product Replacement Approval')
            ->assertSee('Service Material Return Note');
    }
}
