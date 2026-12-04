<?php

namespace Tally\Reporting;

use Tally\Accounting\BillAllocationService;
use Tally\Accounting\BillService;
use Tally\Accounting\Money;
use Tally\Accounting\OpeningBalanceType;
use Tally\Accounting\VoucherStatus;
use Tally\Models\Bill;
use Tally\Models\BillAllocation;
use Tally\Models\Company;
use Tally\Models\Ledger;
use Tally\Support\Queries\DateRange;

class OutstandingReport
{
    public function __construct(
        private readonly BillService $bills,
        private readonly BillAllocationService $allocations,
    ) {}

    /**
     * @return array{rows: list<array<string, string>>, total: string, advances: string, net: string}
     */
    public function receivables(Company $company, string $asOf, ?int $branchId = null, ?int $ledgerId = null): array
    {
        return $this->report($company, $asOf, $branchId, true, $ledgerId);
    }

    /**
     * @return array{rows: list<array<string, string>>, total: string, advances: string, net: string}
     */
    public function payables(Company $company, string $asOf, ?int $branchId = null, ?int $ledgerId = null): array
    {
        return $this->report($company, $asOf, $branchId, false, $ledgerId);
    }

    /**
     * @return array{rows: list<array<string, string>>, total: string, advances: string, net: string}
     */
    private function report(Company $company, string $asOf, ?int $branchId, bool $receivable, ?int $ledgerId = null): array
    {
        if (! $company->usesBillWise()) {
            return $this->ledgerBalances($company, $asOf, $branchId, $receivable, $ledgerId);
        }

        $company->ledgers()
            ->with('accountGroup.parent')
            ->orderBy('name')
            ->when($ledgerId, fn ($query) => $query->whereKey($ledgerId))
            ->get()
            ->filter(fn (Ledger $ledger) => $this->matchesParty($ledger, $receivable) && $ledger->maintainsBillWise())
            ->each(fn (Ledger $ledger) => $this->bills->ensureOpening($ledger));

        $side = $receivable ? OpeningBalanceType::Debit : OpeningBalanceType::Credit;
        $rows = [];
        $total = 0;
        $overdue = 0;
        $paidByBill = $this->allocations->paidCentsByBill($company->id, $asOf);

        $bills = Bill::query()
            ->with(['ledger.accountGroup.parent', 'entry.voucher'])
            ->where('company_id', $company->id)
            ->where('side', $side)
            ->when($ledgerId, fn ($query) => $query->where('ledger_id', $ledgerId))
            ->tap(fn ($query) => DateRange::apply($query, 'bill_date', null, $asOf))
            ->when($branchId, fn ($query) => $query->where(function ($query) use ($branchId) {
                $query->whereNull('branch_id')->orWhere('branch_id', $branchId);
            }))
            ->orderBy('bill_date')
            ->orderBy('bill_number')
            ->get();

        foreach ($bills as $bill) {
            if (! $bill->isActive() || ! $this->matchesParty($bill->ledger, $receivable)) {
                continue;
            }

            $original = Money::cents((string) $bill->original_amount);
            $outstanding = max(0, $original - (int) ($paidByBill[$bill->id] ?? 0));
            $paid = $original - $outstanding;

            if ($outstanding <= 0) {
                continue;
            }

            $total += $outstanding;

            if ($bill->due_date && $bill->due_date->toDateString() < $asOf) {
                $overdue += $outstanding;
            }

            $rows[] = [
                'bill_id' => (string) $bill->id,
                'party' => $bill->ledger->name,
                'bill_number' => $bill->bill_number,
                'bill_date' => $bill->bill_date->format('d M Y'),
                'due_date' => $bill->due_date->format('d M Y'),
                'original' => $bill->original_amount,
                'paid' => Money::format($paid),
                'outstanding' => Money::format($outstanding),
                'overdue' => ($bill->due_date && $bill->due_date->toDateString() < $asOf) ? '1' : '0',
                'side' => $bill->side->label(),
            ];
        }

        $advances = $this->advances($company, $asOf, $branchId, $receivable);

        return [
            'rows' => $rows,
            'total' => Money::format($total),
            'advances' => Money::format($advances),
            'net' => Money::format($total - $advances),
            'overdue' => Money::format($overdue),
        ];
    }

    /**
     * One row per party from the ledger balance when bill-wise tracking is off.
     *
     * @return array{rows: list<array<string, string>>, total: string, advances: string, net: string, overdue: string}
     */
    private function ledgerBalances(Company $company, string $asOf, ?int $branchId, bool $receivable, ?int $ledgerId): array
    {
        $year = $company->financialYears()
            ->whereDate('start_date', '<=', $asOf)
            ->whereDate('end_date', '>=', $asOf)
            ->first()
            ?? $company->financialYears()->orderByDesc('start_date')->first();

        if (! $year) {
            return [
                'rows' => [],
                'total' => '0.00',
                'advances' => '0.00',
                'net' => '0.00',
                'overdue' => '0.00',
            ];
        }

        $rows = [];
        $total = 0;

        foreach (app(LedgerBalances::class)->asOn($company, $branchId, $year, $asOf) as $balance) {
            $ledger = $balance['ledger'];

            if (! $this->matchesParty($ledger, $receivable)) {
                continue;
            }

            if ($ledgerId && (int) $ledger->id !== $ledgerId) {
                continue;
            }

            $cents = $receivable ? (int) $balance['debit'] : (int) $balance['credit'];

            if ($cents <= 0) {
                continue;
            }

            $total += $cents;
            $rows[] = [
                'bill_id' => '',
                'party' => $ledger->name,
                'bill_number' => 'Ledger',
                'bill_date' => \Illuminate\Support\Carbon::parse($asOf)->format('d M Y'),
                'due_date' => '—',
                'original' => Money::format($cents),
                'paid' => '0.00',
                'outstanding' => Money::format($cents),
                'overdue' => '0',
                'side' => $receivable ? 'Dr' : 'Cr',
            ];
        }

        return [
            'rows' => $rows,
            'total' => Money::format($total),
            'advances' => '0.00',
            'net' => Money::format($total),
            'overdue' => '0.00',
        ];
    }

    private function matchesParty(Ledger $ledger, bool $receivable): bool
    {
        return $receivable ? $ledger->isCustomer() : $ledger->isSupplier();
    }

    private function advances(Company $company, string $asOf, ?int $branchId, bool $receivable): int
    {
        $allocations = BillAllocation::query()
            ->with(['ledger.accountGroup.parent', 'bill.entry.voucher', 'voucher'])
            ->where('company_id', $company->id)
            ->whereHas('voucher', function ($query) use ($asOf, $branchId) {
                $query->where('status', VoucherStatus::Posted)
                    ->tap(fn ($query) => DateRange::apply($query, 'voucher_date', null, $asOf))
                    ->when($branchId, fn ($query) => $query->where('branch_id', $branchId));
            })
            ->get();

        $total = 0;

        foreach ($allocations as $allocation) {
            if (! $this->matchesParty($allocation->ledger, $receivable)) {
                continue;
            }

            $againstActiveBill = $allocation->bill && $allocation->bill->isActive();

            if ($againstActiveBill) {
                continue;
            }

            $total += Money::cents((string) $allocation->amount);
        }

        $company->ledgers()->with('accountGroup.parent')->get()->each(function (Ledger $ledger) use (&$total, $receivable) {
            if (! $this->matchesParty($ledger, $receivable)) {
                return;
            }

            $opening = Money::cents((string) $ledger->opening_balance);

            if ($opening === 0) {
                return;
            }

            $advanceOpening = $receivable
                ? $ledger->opening_balance_type === OpeningBalanceType::Credit
                : $ledger->opening_balance_type === OpeningBalanceType::Debit;

            if ($advanceOpening) {
                $total += $opening;
            }
        });

        return $total;
    }
}
