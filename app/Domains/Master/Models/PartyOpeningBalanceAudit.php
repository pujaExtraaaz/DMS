<?php

namespace App\Domains\Master\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartyOpeningBalanceAudit extends Model
{
    protected $fillable = [
        'customer_id',
        'user_id',
        'action',
        'old_amount',
        'old_type',
        'old_date',
        'new_amount',
        'new_type',
        'new_date',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'old_amount' => 'decimal:2',
            'new_amount' => 'decimal:2',
            'old_date' => 'date',
            'new_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
