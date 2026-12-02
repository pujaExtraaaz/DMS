<?php

namespace App\Domains\Hrms\Models;

use App\Domains\Master\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseClaimVisit extends Model
{
    protected $fillable = [
        'expense_claim_id',
        'customer_id',
        'outlet_name',
        'customer_type',
        'contact_person',
        'mobile',
        'visit_in_time',
        'visit_out_time',
        'visit_purpose',
        'remarks',
        'next_follow_up_date',
        'photo_path',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'next_follow_up_date' => 'date',
        ];
    }

    public function expenseClaim(): BelongsTo
    {
        return $this->belongsTo(ExpenseClaim::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
