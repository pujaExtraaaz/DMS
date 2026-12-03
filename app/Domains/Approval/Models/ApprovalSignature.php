<?php

namespace App\Domains\Approval\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ApprovalSignature extends Model
{
    protected $fillable = [
        'approval_instance_event_id',
        'user_id',
        'signature_path',
        'confirmation_hash',
        'ip_address',
        'user_agent',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Approval signatures cannot be edited.'));
        static::deleting(fn () => throw new LogicException('Approval signatures cannot be deleted.'));
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ApprovalInstanceEvent::class, 'approval_instance_event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
