<?php

namespace App\Domains\Approval\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ApprovalInstance extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'pending' => 'Pending',
        'checked' => 'Checked',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'returned' => 'Returned for Correction',
        'final_approved' => 'Final Approved',
    ];

    protected $fillable = [
        'approval_route_template_id',
        'approvable_type',
        'approvable_id',
        'form_type',
        'title',
        'status',
        'current_stage_sequence',
        'submitted_by',
        'submitted_at',
        'pending_approver_user_id',
        'pending_approver_role',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'finalized_at' => 'datetime',
            'current_stage_sequence' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ApprovalRouteTemplate::class, 'approval_route_template_id');
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function pendingApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pending_approver_user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ApprovalInstanceEvent::class)->orderByDesc('acted_at')->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function isFinalized(): bool
    {
        return in_array($this->status, ['final_approved', 'rejected'], true) || $this->finalized_at !== null;
    }
}
