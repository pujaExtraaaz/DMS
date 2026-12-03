<?php

namespace App\Domains\Payment\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class InvoiceOverdueFollowupEntry extends Model
{
    public const MODES = [
        'call' => 'Call',
        'whatsapp' => 'WhatsApp',
        'email' => 'Email',
        'visit' => 'Visit',
        'other' => 'Other',
    ];

    protected $fillable = [
        'invoice_overdue_followup_id',
        'person_spoken_to',
        'mobile_number',
        'discussion',
        'promised_payment_date',
        'remarks',
        'follow_up_mode',
        'followed_up_at',
        'next_follow_up_at',
        'escalation_level',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'promised_payment_date' => 'date',
            'followed_up_at' => 'datetime',
            'next_follow_up_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Overdue follow-up history entries cannot be edited. Record a new follow-up instead.');
        });

        static::deleting(function () {
            throw new LogicException('Overdue follow-up history entries cannot be deleted.');
        });
    }

    public function followup(): BelongsTo
    {
        return $this->belongsTo(InvoiceOverdueFollowup::class, 'invoice_overdue_followup_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function modeLabel(): string
    {
        return self::MODES[$this->follow_up_mode] ?? ucfirst((string) $this->follow_up_mode);
    }
}
