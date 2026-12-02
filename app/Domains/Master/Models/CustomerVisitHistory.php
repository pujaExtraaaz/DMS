<?php

namespace App\Domains\Master\Models;

use App\Domains\Hrms\Models\Employee;
use App\Domains\Hrms\Models\ExpenseClaim;
use App\Domains\Hrms\Models\ExpenseClaimVisit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerVisitHistory extends Model
{
    protected $fillable = [
        'customer_id',
        'expense_claim_id',
        'expense_claim_visit_id',
        'visit_date',
        'contact_person',
        'meeting_remarks',
        'next_follow_up_date',
        'employee_id',
        'employee_name',
        'visit_purpose',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'next_follow_up_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function expenseClaim(): BelongsTo
    {
        return $this->belongsTo(ExpenseClaim::class);
    }

    public function expenseClaimVisit(): BelongsTo
    {
        return $this->belongsTo(ExpenseClaimVisit::class);
    }
}
