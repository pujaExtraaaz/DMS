<?php

namespace App\Domains\Approval\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalRouteStage extends Model
{
    protected $fillable = [
        'approval_route_template_id',
        'sequence',
        'stage_key',
        'stage_label',
        'approver_role',
        'approver_user_id',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(ApprovalRouteTemplate::class, 'approval_route_template_id');
    }

    public function approverUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }
}
