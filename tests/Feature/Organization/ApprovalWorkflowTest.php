<?php

namespace Tests\Feature\Organization;

use App\Domains\Approval\Models\ApprovalInstance;
use App\Domains\Approval\Models\ApprovalRouteStage;
use App\Domains\Approval\Models\ApprovalRouteTemplate;
use App\Domains\Approval\Services\ApprovalWorkflowService;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Organization\Models\Company;
use App\Domains\Purchasing\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $submitter;

    protected User $approver;

    protected Company $company;

    protected ApprovalRouteTemplate $template;

    protected Customer $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['organization.view', 'organization.manage'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $admin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->givePermissionTo(['organization.view', 'organization.manage']);
        Role::firstOrCreate(['name' => 'finance', 'guard_name' => 'web']);

        $this->company = Company::create([
            'name' => 'Approval Co',
            'code' => 'APR',
            'is_active' => true,
        ]);

        $type = CustomerType::create(['name' => 'Vendor', 'code' => 'VEN', 'is_active' => true]);
        $this->supplier = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $type->id,
            'name' => 'Approval Supplier',
            'code' => 'AS-01',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'is_active' => true,
        ]);

        $this->submitter = User::factory()->create(['company_id' => $this->company->id, 'name' => 'Submitter']);
        $this->submitter->assignRole($admin);

        $this->approver = User::factory()->create(['company_id' => $this->company->id, 'name' => 'Approver']);
        $this->approver->assignRole('finance');
        $this->approver->givePermissionTo(['organization.view', 'organization.manage']);

        $this->template = ApprovalRouteTemplate::create([
            'name' => 'PO Route',
            'form_type' => 'purchase_order',
            'company_id' => $this->company->id,
            'allow_self_approve' => false,
            'is_active' => true,
        ]);

        ApprovalRouteStage::create([
            'approval_route_template_id' => $this->template->id,
            'sequence' => 1,
            'stage_key' => 'checked',
            'stage_label' => 'Checked',
            'approver_role' => 'finance',
        ]);
        ApprovalRouteStage::create([
            'approval_route_template_id' => $this->template->id,
            'sequence' => 2,
            'stage_key' => 'final_approved',
            'stage_label' => 'Final',
            'approver_user_id' => $this->approver->id,
            'approver_role' => 'finance',
        ]);
    }

    public function test_route_config_and_full_workflow(): void
    {
        Storage::fake('public');

        $this->actingAs($this->submitter)
            ->get(route('organization.approval-routes.index'))
            ->assertOk()
            ->assertSee('Approval Routes');

        $this->actingAs($this->submitter)
            ->post(route('organization.approval-routes.store'), [
                'name' => 'Expense Route',
                'form_type' => 'expense_claim',
                'company_id' => $this->company->id,
                'is_active' => 1,
                'stages' => [
                    ['stage_key' => 'approved', 'stage_label' => 'Approved', 'approver_role' => 'finance', 'approver_user_id' => null],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('organization.approval-routes.index'));

        $this->assertDatabaseHas('approval_route_templates', [
            'name' => 'Expense Route',
            'form_type' => 'expense_claim',
        ]);

        $po = PurchaseOrder::create([
            'company_id' => $this->company->id,
            'supplier_id' => $this->supplier->id,
            'po_no' => 'PO-APR-001',
            'po_date' => now()->toDateString(),
            'status' => 'pending_approval',
            'grand_total' => 1000,
            'created_by' => $this->submitter->id,
        ]);

        $workflow = app(ApprovalWorkflowService::class);
        $instance = $workflow->submit($po, 'purchase_order', $this->submitter, 'PO-APR-001', $this->company->id);
        $this->assertSame('pending', $instance->status);
        $this->assertSame(1, $instance->current_stage_sequence);

        try {
            $workflow->decide($instance, $this->submitter, 'approve');
            $this->fail('Self-approve should be blocked');
        } catch (ValidationException) {
            // expected
        }

        $advanced = $workflow->decide($instance->fresh(), $this->approver, 'approve', 'Looks good');
        $this->assertSame('checked', $advanced->status);
        $this->assertSame(2, $advanced->current_stage_sequence);

        $this->actingAs($this->approver)
            ->post(route('organization.approvals.decide', $advanced), [
                'action' => 'return',
                'remarks' => 'Need supplier quote attached',
            ])
            ->assertRedirect();

        $this->assertSame('returned', $advanced->fresh()->status);

        $resubmitted = $workflow->submit($po->fresh(), 'purchase_order', $this->submitter, 'PO-APR-001', $this->company->id);
        $workflow->decide($resubmitted, $this->approver, 'approve', 'Checked again');

        $file = UploadedFile::fake()->image('sign.png');
        $this->actingAs($this->approver)
            ->post(route('organization.approvals.decide', $resubmitted->fresh()), [
                'action' => 'approve',
                'remarks' => 'Final OK',
                'signature' => $file,
            ])
            ->assertRedirect();

        $final = ApprovalInstance::query()->whereKey($resubmitted->id)->first();
        $this->assertSame('final_approved', $final->status);
        $this->assertNotNull($final->finalized_at);
        $this->assertNotNull(
            $final->events()->where('action', 'approve')->orderByDesc('id')->first()?->signature
        );

        try {
            $workflow->decide($final->fresh(), $this->approver, 'approve', 'again');
            $this->fail('Finalized approval should be locked');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('approval', $e->errors());
        }
    }

    public function test_reject_requires_remarks(): void
    {
        $po = PurchaseOrder::create([
            'company_id' => $this->company->id,
            'supplier_id' => $this->supplier->id,
            'po_no' => 'PO-APR-002',
            'po_date' => now()->toDateString(),
            'status' => 'pending_approval',
            'grand_total' => 500,
            'created_by' => $this->submitter->id,
        ]);

        $workflow = app(ApprovalWorkflowService::class);
        $instance = $workflow->submit($po, 'purchase_order', $this->submitter, null, $this->company->id);

        $this->expectException(ValidationException::class);
        $workflow->decide($instance, $this->approver, 'reject', null);
    }
}
