<?php

namespace App\Domains\Payment\Models;

use App\Domains\Master\Models\Customer;
use App\Domains\Sales\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceOverdueFollowup extends Model
{
    public const LEVEL_SALES_EXECUTIVE = 'sales_executive';

    public const LEVEL_SALES_EXEC_MANAGER = 'sales_exec_manager';

    public const LEVEL_ACCOUNTS_HEAD = 'accounts_head';

    public const LEVEL_DIRECTOR = 'director';

    public const LEVELS = [
        self::LEVEL_SALES_EXECUTIVE => 'Sales Executive',
        self::LEVEL_SALES_EXEC_MANAGER => 'Sales Executive + Manager',
        self::LEVEL_ACCOUNTS_HEAD => 'Accounts Head',
        self::LEVEL_DIRECTOR => 'Director / Management',
    ];

    public const STATUS_OPEN = 'open';

    public const STATUS_IN_FOLLOWUP = 'in_followup';

    public const STATUS_PROMISED = 'promised';

    public const STATUS_MISSED_PROMISE = 'missed_promise';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_OPEN => 'Open',
        self::STATUS_IN_FOLLOWUP => 'In Follow-up',
        self::STATUS_PROMISED => 'Promised',
        self::STATUS_MISSED_PROMISE => 'Missed Commitment',
        self::STATUS_CLOSED => 'Closed',
    ];

    protected $fillable = [
        'invoice_id',
        'customer_id',
        'salesperson_id',
        'invoice_amount',
        'amount_received',
        'outstanding_amount',
        'invoice_date',
        'due_date',
        'overdue_days',
        'escalation_level',
        'action_required',
        'status',
        'promised_payment_date',
        'last_follow_up_at',
        'next_follow_up_at',
        'missed_commitment',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'invoice_amount' => 'decimal:2',
            'amount_received' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
            'invoice_date' => 'date',
            'due_date' => 'date',
            'promised_payment_date' => 'date',
            'last_follow_up_at' => 'datetime',
            'next_follow_up_at' => 'datetime',
            'missed_commitment' => 'boolean',
            'closed_at' => 'datetime',
            'overdue_days' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesperson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'salesperson_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(InvoiceOverdueFollowupEntry::class)->orderByDesc('followed_up_at')->orderByDesc('id');
    }

    public function escalationLabel(): string
    {
        return self::LEVELS[$this->escalation_level] ?? ucfirst(str_replace('_', ' ', (string) $this->escalation_level));
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function escalationColourClasses(): string
    {
        return match ($this->escalation_level) {
            self::LEVEL_SALES_EXECUTIVE => 'bg-amber-100 text-amber-900 border-amber-200',
            self::LEVEL_SALES_EXEC_MANAGER => 'bg-amber-300 text-amber-950 border-amber-400',
            self::LEVEL_ACCOUNTS_HEAD => 'bg-rose-100 text-rose-900 border-rose-200',
            self::LEVEL_DIRECTOR => 'bg-rose-700 text-white border-rose-800',
            default => 'bg-slate-100 text-slate-800 border-slate-200',
        };
    }

    public function overdueRangeLabel(): string
    {
        $days = (int) $this->overdue_days;
        if ($days <= 7) {
            return '0–7 days';
        }
        if ($days <= 15) {
            return '8–15 days';
        }
        if ($days <= 30) {
            return '16–30 days';
        }

        return '31+ days';
    }

    public static function escalationForDays(int $overdueDays): array
    {
        if ($overdueDays <= 7) {
            return [
                'level' => self::LEVEL_SALES_EXECUTIVE,
                'action' => 'Sales Executive to contact customer and record follow-up.',
            ];
        }
        if ($overdueDays <= 15) {
            return [
                'level' => self::LEVEL_SALES_EXEC_MANAGER,
                'action' => 'Sales Executive + Manager joint follow-up required.',
            ];
        }
        if ($overdueDays <= 30) {
            return [
                'level' => self::LEVEL_ACCOUNTS_HEAD,
                'action' => 'Accounts Head to escalate collection and review credit.',
            ];
        }

        return [
            'level' => self::LEVEL_DIRECTOR,
            'action' => 'Director / Management intervention required.',
        ];
    }
}
