<?php

namespace Tests\Feature\Reporting;

use App\Domains\Approval\Models\ApprovalInstance;
use App\Domains\Approval\Models\ApprovalRouteTemplate;
use App\Domains\Hrms\Models\Employee;
use App\Domains\Hrms\Models\EmployeeDocument;
use App\Domains\Hrms\Models\LeaveRequest;
use App\Domains\Hrms\Models\LeaveType;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardActionWidgetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_action_widgets_with_live_counts(): void
    {
        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $company = Company::create([
            'name' => 'Dash Co',
            'code' => 'DSH',
            'is_active' => true,
        ]);
        $user = User::factory()->create(['company_id' => $company->id]);
        $user->assignRole($role);

        FinancialYear::create([
            'company_id' => $company->id,
            'name' => '2026-27',
            'starts_on' => '2026-04-01',
            'ends_on' => '2027-03-31',
            'is_current' => true,
            'is_closed' => false,
        ]);

        $type = CustomerType::create(['name' => 'Vendor', 'code' => 'VEN', 'is_active' => true]);
        Customer::create([
            'company_id' => $company->id,
            'customer_type_id' => $type->id,
            'name' => 'New Supplier LLC',
            'code' => 'SUP-01',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'is_active' => true,
        ]);

        $template = ApprovalRouteTemplate::create([
            'name' => 'Dash Route',
            'form_type' => 'purchase_order',
            'is_active' => true,
        ]);
        ApprovalInstance::create([
            'approval_route_template_id' => $template->id,
            'approvable_type' => Company::class,
            'approvable_id' => $company->id,
            'form_type' => 'purchase_order',
            'title' => 'Pending PO Widget',
            'status' => 'pending',
            'current_stage_sequence' => 1,
            'submitted_by' => $user->id,
            'submitted_at' => now()->subDay(),
        ]);

        $employee = Employee::create([
            'company_id' => $company->id,
            'employee_code' => 'E-001',
            'name' => 'Alex Employee',
            'status' => 'active',
        ]);
        $leaveType = LeaveType::create(['name' => 'CL', 'code' => 'CL', 'is_active' => true, 'is_paid' => true]);
        LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'from_date' => now()->addDays(3)->toDateString(),
            'to_date' => now()->addDays(5)->toDateString(),
            'days' => 3,
            'reason' => 'Personal',
            'status' => 'pending',
        ]);
        EmployeeDocument::create([
            'employee_id' => $employee->id,
            'document_type' => 'Passport',
            'file_path' => 'docs/passport.pdf',
            'expires_on' => now()->addDays(20)->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Action Queue');
        $response->assertSee('Pending Approvals');
        $response->assertSee('Pending PO Widget');
        $response->assertSee('Vendor Registrations');
        $response->assertSee('New Supplier');
        $response->assertSee('Leave Requests');
        $response->assertSee('Expiring Documents');
        $response->assertSee('Passport');
    }
}
