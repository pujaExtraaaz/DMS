<?php

namespace App\Http\Controllers\Organization;

use App\Domains\Approval\Models\ApprovalRouteStage;
use App\Domains\Approval\Models\ApprovalRouteTemplate;
use App\Domains\Organization\Models\Company;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApprovalRouteController extends Controller
{
    public function index(): View
    {
        $templates = ApprovalRouteTemplate::query()
            ->with(['stages', 'company'])
            ->orderBy('form_type')
            ->orderBy('name')
            ->get();

        return view('organization.approval-routes.index', compact('templates'));
    }

    public function create(): View
    {
        return view('organization.approval-routes.form', [
            'template' => new ApprovalRouteTemplate(['is_active' => true]),
            'companies' => Company::query()->where('is_active', true)->orderBy('name')->get(),
            'users' => User::query()->orderBy('name')->limit(300)->get(['id', 'name']),
            'formTypes' => $this->formTypes(),
            'stageKeys' => $this->stageKeys(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            $template = ApprovalRouteTemplate::create(collect($data)->except('stages')->all());
            foreach ($data['stages'] as $i => $stage) {
                ApprovalRouteStage::create([
                    'approval_route_template_id' => $template->id,
                    'sequence' => $i + 1,
                    'stage_key' => $stage['stage_key'],
                    'stage_label' => $stage['stage_label'] ?? null,
                    'approver_role' => $stage['approver_role'] ?? null,
                    'approver_user_id' => $stage['approver_user_id'] ?? null,
                ]);
            }
        });

        return $this->flashSuccess('Approval route created.', 'organization.approval-routes.index');
    }

    public function edit(ApprovalRouteTemplate $template): View
    {
        $template->load('stages');

        return view('organization.approval-routes.form', [
            'template' => $template,
            'companies' => Company::query()->where('is_active', true)->orderBy('name')->get(),
            'users' => User::query()->orderBy('name')->limit(300)->get(['id', 'name']),
            'formTypes' => $this->formTypes(),
            'stageKeys' => $this->stageKeys(),
        ]);
    }

    public function update(Request $request, ApprovalRouteTemplate $template): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($template, $data) {
            $template->update(collect($data)->except('stages')->all());
            $template->stages()->delete();
            foreach ($data['stages'] as $i => $stage) {
                ApprovalRouteStage::create([
                    'approval_route_template_id' => $template->id,
                    'sequence' => $i + 1,
                    'stage_key' => $stage['stage_key'],
                    'stage_label' => $stage['stage_label'] ?? null,
                    'approver_role' => $stage['approver_role'] ?? null,
                    'approver_user_id' => $stage['approver_user_id'] ?? null,
                ]);
            }
        });

        return $this->flashSuccess('Approval route updated.', 'organization.approval-routes.index');
    }

    protected function validated(Request $request): array
    {
        $stages = collect($request->input('stages', []))->map(function ($stage) {
            if (! is_array($stage)) {
                return $stage;
            }
            $stage['approver_user_id'] = ! empty($stage['approver_user_id']) ? $stage['approver_user_id'] : null;
            $stage['approver_role'] = ! empty($stage['approver_role']) ? $stage['approver_role'] : null;
            $stage['stage_label'] = ! empty($stage['stage_label']) ? $stage['stage_label'] : null;

            return $stage;
        })->all();

        $request->merge([
            'company_id' => $request->input('company_id') ?: null,
            'department_id' => $request->input('department_id') ?: null,
            'stages' => $stages,
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'form_type' => 'required|string|max:80',
            'company_id' => 'nullable|exists:companies,id',
            'department_id' => 'nullable|integer',
            'stages' => 'required|array|min:1',
            'stages.*.stage_key' => 'required|in:checked,approved,final_approved',
            'stages.*.stage_label' => 'nullable|string|max:255',
            'stages.*.approver_role' => 'nullable|string|max:120',
            'stages.*.approver_user_id' => 'nullable|exists:users,id',
        ]);
        $validated['allow_self_approve'] = $request->boolean('allow_self_approve');
        $validated['is_active'] = $request->boolean('is_active', true);

        return $validated;
    }

    protected function formTypes(): array
    {
        return [
            'purchase_order' => 'Purchase Order',
            'expense_claim' => 'Expense Claim',
            'service_replacement' => 'Service Product Replacement',
            'leave_request' => 'Leave Request',
        ];
    }

    protected function stageKeys(): array
    {
        return [
            'checked' => 'Checked By',
            'approved' => 'Approved By',
            'final_approved' => 'Final Approved By',
        ];
    }
}
