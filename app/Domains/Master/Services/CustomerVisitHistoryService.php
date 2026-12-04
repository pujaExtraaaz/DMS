<?php

namespace App\Domains\Master\Services;

use App\Domains\Hrms\Models\Employee;
use App\Domains\Hrms\Models\ExpenseClaim;
use App\Domains\Hrms\Models\ExpenseClaimVisit;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerVisitHistory;
use Illuminate\Support\Carbon;

class CustomerVisitHistoryService
{
    public function recordFromExpenseVisit(ExpenseClaim $claim, ExpenseClaimVisit $visit): ?CustomerVisitHistory
    {
        if (! $visit->customer_id) {
            return null;
        }

        $customer = Customer::query()->find($visit->customer_id);
        if (! $customer) {
            return null;
        }

        $employee = $claim->relationLoaded('employee')
            ? $claim->employee
            : Employee::query()->find($claim->employee_id);

        $visitDate = $claim->travel_date?->toDateString()
            ?? $claim->claim_date?->toDateString()
            ?? now()->toDateString();

        $contactPerson = $visit->contact_person;
        $remarks = $visit->remarks ?: $visit->visit_purpose;
        $nextFollowUp = $visit->next_follow_up_date
            ? Carbon::parse($visit->next_follow_up_date)->toDateString()
            : null;
        $employeeName = $employee?->name;

        $history = CustomerVisitHistory::create([
            'customer_id' => $customer->id,
            'expense_claim_id' => $claim->id,
            'expense_claim_visit_id' => $visit->id,
            'visit_date' => $visitDate,
            'contact_person' => $contactPerson,
            'meeting_remarks' => $remarks,
            'next_follow_up_date' => $nextFollowUp,
            'employee_id' => $employee?->id,
            'employee_name' => $employeeName,
            'visit_purpose' => $visit->visit_purpose,
            'source' => 'expense_claim',
        ]);

        $this->refreshCustomerSnapshot($customer, $visitDate, $contactPerson, $remarks, $nextFollowUp, $employee);

        return $history;
    }

    protected function refreshCustomerSnapshot(
        Customer $customer,
        string $visitDate,
        ?string $contactPerson,
        ?string $remarks,
        ?string $nextFollowUp,
        ?Employee $employee,
    ): void {
        $existingLast = $customer->last_visit_date?->toDateString();
        $shouldUpdateVisit = ! $existingLast || $visitDate >= $existingLast;

        $updates = [];

        if ($shouldUpdateVisit) {
            $updates['last_visit_date'] = $visitDate;
            if (filled($contactPerson)) {
                $updates['last_visit_contact_person'] = $contactPerson;
            }
            if (filled($remarks)) {
                $updates['last_visit_remarks'] = $remarks;
            }
            if ($employee) {
                $updates['last_visited_by_employee_id'] = $employee->id;
                $updates['last_visited_by_employee_name'] = $employee->name;
            }
        }

        if (filled($nextFollowUp)) {
            $existingFollowUp = $customer->next_follow_up_date?->toDateString();
            if (! $existingFollowUp || $nextFollowUp >= $existingFollowUp || $shouldUpdateVisit) {
                $updates['next_follow_up_date'] = $nextFollowUp;
            }
        }

        if ($updates !== []) {
            $customer->forceFill($updates)->saveQuietly();
        }
    }
}
