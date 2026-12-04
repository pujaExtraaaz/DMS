<?php

namespace Tally\Accounting;

use Tally\Models\FinancialYear;
use Tally\Models\Ledger;
use Tally\Models\LedgerOpening;
use Illuminate\Support\Collection;

/**
 * Opening balances belong to one financial year.
 * A company-level opening is not repeated on a branch that does not own it.
 */
class LedgerOpeningBook
{
    /** @var array<int, int|null> */
    private array $earliestYearIds = [];

    public function signedCents(Ledger $ledger, FinancialYear $year, ?int $branchId): int
    {
        return $this->signedCentsMap(collect([$ledger]), $year, $branchId)[$ledger->id] ?? 0;
    }

    /**
     * Prefetch openings for many ledgers in a few queries (avoids N+1 in trial balance / P&L / BS).
     *
     * @param  Collection<int, Ledger>|iterable<Ledger>  $ledgers
     * @return array<int, int> ledger_id => signed cents (debit positive, credit negative)
     */
    public function signedCentsMap(iterable $ledgers, FinancialYear $year, ?int $branchId): array
    {
        $ledgers = collect($ledgers)->values();
        if ($ledgers->isEmpty()) {
            return [];
        }

        $ids = $ledgers->pluck('id')->map(fn ($id) => (int) $id)->all();
        $companyId = (int) $ledgers->first()->company_id;

        $rows = LedgerOpening::query()
            ->where('financial_year_id', $year->id)
            ->whereIn('ledger_id', $ids)
            ->when(
                $branchId,
                fn ($query) => $query->where('branch_id', $branchId),
                fn ($query) => $query->whereNull('branch_id'),
            )
            ->get()
            ->keyBy(fn (LedgerOpening $row) => (int) $row->ledger_id);

        $hasAny = [];
        if ($branchId === null) {
            $missingIds = $ledgers
                ->filter(fn (Ledger $ledger) => ! $rows->has((int) $ledger->id))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if ($missingIds !== []) {
                $hasAny = LedgerOpening::query()
                    ->whereIn('ledger_id', $missingIds)
                    ->distinct()
                    ->pluck('ledger_id')
                    ->map(fn ($id) => (int) $id)
                    ->flip()
                    ->all();
            }
        }

        $earliestId = $this->earliestYearId($companyId);
        $map = [];

        foreach ($ledgers as $ledger) {
            $ledgerId = (int) $ledger->id;
            $row = $rows->get($ledgerId);

            if ($row) {
                $map[$ledgerId] = $this->sign(
                    $row->opening_balance_type,
                    Money::cents((string) $row->opening_balance)
                );

                continue;
            }

            if ($branchId !== null) {
                $map[$ledgerId] = 0;

                continue;
            }

            if (isset($hasAny[$ledgerId]) || (int) $earliestId !== (int) $year->id) {
                $map[$ledgerId] = 0;

                continue;
            }

            $map[$ledgerId] = $this->sign(
                $ledger->opening_balance_type,
                Money::cents((string) $ledger->opening_balance)
            );
        }

        return $map;
    }

    public function remember(Ledger $ledger, FinancialYear $year): void
    {
        if ($ledger->company_id !== $year->company_id) {
            return;
        }

        $existing = LedgerOpening::query()
            ->where('ledger_id', $ledger->id)
            ->where('financial_year_id', $year->id)
            ->whereNull('branch_id')
            ->first();

        $values = [
            'company_id' => $ledger->company_id,
            'opening_balance' => $ledger->opening_balance,
            'opening_balance_type' => $ledger->opening_balance_type,
        ];

        if ($existing) {
            $existing->update($values);

            return;
        }

        LedgerOpening::query()->create([
            'ledger_id' => $ledger->id,
            'financial_year_id' => $year->id,
            'branch_id' => null,
            ...$values,
        ]);
    }

    private function earliestYearId(int $companyId): ?int
    {
        if (array_key_exists($companyId, $this->earliestYearIds)) {
            return $this->earliestYearIds[$companyId];
        }

        $id = FinancialYear::query()
            ->where('company_id', $companyId)
            ->orderBy('start_date')
            ->orderBy('id')
            ->value('id');

        return $this->earliestYearIds[$companyId] = $id !== null ? (int) $id : null;
    }

    private function sign(OpeningBalanceType $type, int $cents): int
    {
        return $type === OpeningBalanceType::Credit ? -$cents : $cents;
    }
}
