<?php

namespace App\Http\Controllers\Organization;

use App\Domains\Approval\Models\ApprovalInstance;
use App\Domains\Approval\Services\ApprovalWorkflowService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalInboxController extends Controller
{
    public function __construct(
        protected ApprovalWorkflowService $approvalWorkflowService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = ApprovalInstance::query()
            ->with(['submitter', 'pendingApprover', 'template'])
            ->whereIn('status', ['pending', 'submitted', 'checked', 'approved'])
            ->when(! $user->hasRole('super-admin'), function ($q) use ($user) {
                $q->where(function ($inner) use ($user) {
                    $inner->where('pending_approver_user_id', $user->id);
                    foreach ($user->getRoleNames() as $role) {
                        $inner->orWhere('pending_approver_role', $role);
                    }
                });
            })
            ->orderBy('submitted_at');

        return view('organization.approvals.index', [
            'rows' => $query->paginate(25)->withQueryString(),
        ]);
    }

    public function show(ApprovalInstance $approval): View
    {
        $approval->load(['events.user', 'events.signature', 'template.stages', 'submitter', 'approvable']);

        return view('organization.approvals.show', compact('approval'));
    }

    public function decide(Request $request, ApprovalInstance $approval): RedirectResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject,return',
            'remarks' => 'nullable|string|max:2000',
            'signature' => 'nullable|image|max:4096',
        ]);

        $this->approvalWorkflowService->decide(
            $approval,
            $request->user(),
            $validated['action'],
            $validated['remarks'] ?? null,
            $request
        );

        return $this->flashSuccess('Approval decision recorded.', 'organization.approvals.show', ['approval' => $approval]);
    }
}
