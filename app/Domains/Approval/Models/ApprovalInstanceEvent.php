<?php

namespace App\Domains\Approval\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class ApprovalInstanceEvent extends Model
{
    protected $fillable = [
        'approval_instance_id',
        'stage_key',
        'stage_sequence',
        'action',
        'remarks',
        'user_id',
        'acted_at',
    ];

    protected function casts(): array
    {
        return [
            'acted_at' => 'datetime',
            'stage_sequence' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Approval history events cannot be edited.'));
        static::deleting(fn () => throw new LogicException('Approval history events cannot be deleted.'));
    }

    public function instance(): BelongsTo
    {
        return $this->belongsTo(ApprovalInstance::class, 'approval_instance_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function signature(): HasOne
    {
        return $this->hasOne(ApprovalSignature::class);
    }
}
