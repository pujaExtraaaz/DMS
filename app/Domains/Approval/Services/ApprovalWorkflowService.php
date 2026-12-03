<?php

namespace App\Domains\Approval\Services;

use App\Domains\Approval\Models\ApprovalInstance;
use App\Domains\Approval\Models\ApprovalInstanceEvent;
use App\Domains\Approval\Models\ApprovalRouteTemplate;
use App\Domains\Approval\Models\ApprovalSignature;
use App\Models\User;
use App\Support\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ApprovalWorkflowService
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}

    public function resolveTemplate(string $formType, ?int $companyId = null, ?int $departmentId = null): ?ApprovalRouteTemplate
    {
        return ApprovalRouteTemplate::query()
            ->with('stages')
            ->where('is_active', true)
            ->where('form_type', $formType)
            ->when($companyId, fn ($q) => $q->where(fn ($inner) => $inner->whereNull('company_id')->orWhere('company_id', $companyId)))
            ->when($departmentId, fn ($q) => $q->where(fn ($inner) => $inner->whereNull('department_id')->orWhere('department_id', $departmentId)))
            ->orderByRaw('company_id is null')
            ->orderByRaw('department_id is null')
            ->first();
    }

    public function submitIfConfigured(Model $document, string $formType, User $actor, ?string $title = null, ?int $companyId = null, ?int $departmentId = null): ?ApprovalInstance
    {
        $template = $this->resolveTemplate($formType, $companyId, $departmentId);
        if (! $template || $template->stages->isEmpty()) {
            return null;
        }

        return $this->submit($document, $formType, $actor, $title, $companyId, $departmentId);
    }

    public function submit(Model $document, string $formType, User $actor, ?string $title = null, ?int $companyId = null, ?int $departmentId = null): ApprovalInstance
    {
        return DB::transaction(function () use ($document, $formType, $actor, $title, $companyId, $departmentId) {
            $template = $this->resolveTemplate($formType, $companyId, $departmentId);
            if (! $template || $template->stages->isEmpty()) {
                throw ValidationException::withMessages([
                    'approval' => 'No active approval route is configured for this form type.',
                ]);
            }

            $first = $template->stages->sortBy('sequence')->first();

            $instance = ApprovalInstance::query()->updateOrCreate(
                [
                    'approvable_type' => $document->getMorphClass(),
                    'approvable_id' => $document->getKey(),
                ],
                [
                    'approval_route_template_id' => $template->id,
                    'form_type' => $formType,
                    'title' => $title ?: class_basename($document).' #'.$document->getKey(),
                    'status' => 'pending',
                    'current_stage_sequence' => (int) $first->sequence,
                    'submitted_by' => $actor->id,
                    'submitted_at' => now(),
                    'pending_approver_user_id' => $first->approver_user_id,
                    'pending_approver_role' => $first->approver_role,
                    'finalized_at' => null,
                ]
            );

            $this->recordEvent($instance, $actor, 'submit', $first->stage_key, (int) $first->sequence, 'Submitted for approval');
            $this->auditLogService->approval($document, 'submitted', 'pending', 'Submitted for approval');

            return $instance->fresh(['template.stages', 'events']);
        });
    }

    public function decide(ApprovalInstance $instance, User $actor, string $action, ?string $remarks = null, ?Request $request = null): ApprovalInstance
    {
        return DB::transaction(function () use ($instance, $actor, $action, $remarks, $request) {
            if ($instance->isFinalized()) {
                throw ValidationException::withMessages(['approval' => 'This approval is already finalized.']);
            }

            $template = $instance->template()->with('stages')->first();
            if (! $template) {
                throw ValidationException::withMessages(['approval' => 'Approval route template missing.']);
            }

            $stages = $template->stages->sortBy('sequence')->values();
            $current = $stages->firstWhere('sequence', $instance->current_stage_sequence);
            if (! $current) {
                throw ValidationException::withMessages(['approval' => 'Current approval stage is invalid.']);
            }

            $this->assertCanAct($instance, $template, $current, $actor);

            if (in_array($action, ['reject', 'return'], true) && blank($remarks)) {
                throw ValidationException::withMessages(['remarks' => 'Remarks are required when rejecting or returning for correction.']);
            }

            $event = $this->recordEvent($instance, $actor, $action, $current->stage_key, (int) $current->sequence, $remarks);
            $this->attachSignature($event, $actor, $request);

            if ($action === 'reject') {
                $instance->update([
                    'status' => 'rejected',
                    'pending_approver_user_id' => null,
                    'pending_approver_role' => null,
                    'finalized_at' => now(),
                ]);
                $this->auditLogService->approval($instance->approvable, 'rejected', 'rejected', $remarks);

                return $instance->fresh(['events.signature', 'template.stages']);
            }

            if ($action === 'return') {
                $instance->update([
                    'status' => 'returned',
                    'current_stage_sequence' => 0,
                    'pending_approver_user_id' => null,
                    'pending_approver_role' => null,
                    'finalized_at' => null,
                ]);
                $this->auditLogService->approval($instance->approvable, 'returned', 'returned', $remarks);

                return $instance->fresh(['events.signature', 'template.stages']);
            }

            if ($action !== 'approve') {
                throw ValidationException::withMessages(['action' => 'Unsupported approval action.']);
            }

            $next = $stages->first(fn ($stage) => (int) $stage->sequence > (int) $current->sequence);
            if ($next) {
                $status = match ($current->stage_key) {
                    'checked' => 'checked',
                    'approved' => 'approved',
                    default => 'pending',
                };
                $instance->update([
                    'status' => $status,
                    'current_stage_sequence' => (int) $next->sequence,
                    'pending_approver_user_id' => $next->approver_user_id,
                    'pending_approver_role' => $next->approver_role,
                ]);
                $this->auditLogService->approval($instance->approvable, 'approved_stage', 'approved', $remarks ?: 'Stage approved');
            } else {
                $instance->update([
                    'status' => 'final_approved',
                    'pending_approver_user_id' => null,
                    'pending_approver_role' => null,
                    'finalized_at' => now(),
                ]);
                $this->auditLogService->approval($instance->approvable, 'final_approved', 'final_approved', $remarks ?: 'Final approved');
                $this->syncDocumentApprovedBy($instance, $actor);
            }

            return $instance->fresh(['events.signature', 'template.stages']);
        });
    }

    protected function assertCanAct(ApprovalInstance $instance, ApprovalRouteTemplate $template, $current, User $actor): void
    {
        if (! $template->allow_self_approve && (int) $instance->submitted_by === (int) $actor->id) {
            throw ValidationException::withMessages(['approval' => 'You cannot approve your own submission.']);
        }

        if ($current->approver_user_id && (int) $current->approver_user_id !== (int) $actor->id && ! $actor->hasRole('super-admin')) {
            throw ValidationException::withMessages(['approval' => 'You are not the assigned approver for this stage.']);
        }

        if ($current->approver_role && ! $actor->hasRole('super-admin') && ! $actor->hasRole($current->approver_role)) {
            $hasPermission = false;
            try {
                $hasPermission = $actor->hasPermissionTo($current->approver_role);
            } catch (\Throwable) {
                $hasPermission = false;
            }

            if (! $hasPermission) {
                throw ValidationException::withMessages(['approval' => 'You do not have the required approver role for this stage.']);
            }
        }
    }

    protected function recordEvent(ApprovalInstance $instance, User $actor, string $action, ?string $stageKey, ?int $sequence, ?string $remarks): ApprovalInstanceEvent
    {
        return ApprovalInstanceEvent::create([
            'approval_instance_id' => $instance->id,
            'stage_key' => $stageKey,
            'stage_sequence' => $sequence,
            'action' => $action,
            'remarks' => $remarks,
            'user_id' => $actor->id,
            'acted_at' => now(),
        ]);
    }

    protected function attachSignature(ApprovalInstanceEvent $event, User $actor, ?Request $request): ApprovalSignature
    {
        $path = null;
        if ($request?->hasFile('signature')) {
            $path = $request->file('signature')->store('approval-signatures/'.$event->approval_instance_id, 'public');
        }

        $payload = implode('|', [
            $event->id,
            $actor->id,
            $event->action,
            now()->toIso8601String(),
            $request?->ip(),
        ]);

        return ApprovalSignature::create([
            'approval_instance_event_id' => $event->id,
            'user_id' => $actor->id,
            'signature_path' => $path,
            'confirmation_hash' => hash('sha256', $payload),
            'ip_address' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 1000),
        ]);
    }

    protected function syncDocumentApprovedBy(ApprovalInstance $instance, User $actor): void
    {
        $doc = $instance->approvable;
        if (! $doc instanceof Model) {
            return;
        }

        $updates = [];
        if ($doc->isFillable('approved_by') || array_key_exists('approved_by', $doc->getAttributes())) {
            $updates['approved_by'] = $actor->id;
        }
        if ($doc->isFillable('approved_at') || array_key_exists('approved_at', $doc->getAttributes())) {
            $updates['approved_at'] = now();
        }
        if ($doc->isFillable('status') && in_array($doc->status, ['pending_approval', 'submitted'], true)) {
            $updates['status'] = 'approved';
        }
        if ($updates !== []) {
            $doc->forceFill($updates)->save();
        }
    }
}
