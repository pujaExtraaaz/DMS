<?php

namespace Tests\Unit\Tally\Reporting;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesBooksCompany;
use Tests\TestCase;
use Tally\Accounting\BillAllocationService;
use Tally\Accounting\LedgerOpeningBook;
use Tally\Accounting\Money;
use Tally\Accounting\OpeningBalanceType;
use Tally\Accounting\VoucherStatus;
use Tally\Accounting\VoucherType;
use Tally\Models\Bill;
use Tally\Models\BillAllocation;
use Tally\Models\Voucher;
use Tally\Parties\PartyService;
use Tally\Reporting\FinancialReports;
use Tally\Reporting\LedgerBalances;

class BooksReportPerformanceTest extends TestCase
{
    use CreatesBooksCompany;
    use RefreshDatabase;

    public function test_opening_book_batch_map_matches_per_ledger_signed_cents(): void
    {
        $company = $this->makeCompany();
        $year = $company->financialYears()->firstOrFail();

        app(PartyService::class)->save($company, [
            'type' => 'customer',
            'name' => 'Perf Customer',
            'opening_balance' => '250.00',
            'opening_balance_type' => 'debit',
            'is_active' => true,
        ]);
        app(PartyService::class)->save($company, [
            'type' => 'supplier',
            'name' => 'Perf Supplier',
            'opening_balance' => '125.50',
            'opening_balance_type' => 'credit',
            'is_active' => true,
        ]);

        $ledgers = $company->ledgers()->orderBy('name')->get();
        $this->assertNotEmpty($ledgers);

        $book = app(LedgerOpeningBook::class);
        $map = $book->signedCentsMap($ledgers, $year, null);

        foreach ($ledgers as $ledger) {
            $this->assertSame(
                $book->signedCents($ledger, $year, null),
                $map[$ledger->id] ?? 0,
                'Opening mismatch for ledger '.$ledger->name
            );
        }
    }

    public function test_trial_balance_and_balance_sheet_reuse_cached_as_on(): void
    {
        $company = $this->makeCompany();
        $year = $company->financialYears()->firstOrFail();
        $to = $year->end_date->toDateString();

        app(PartyService::class)->save($company, [
            'type' => 'customer',
            'name' => 'TB Customer',
            'opening_balance' => '100.00',
            'opening_balance_type' => 'debit',
            'is_active' => true,
        ]);

        $balances = app(LedgerBalances::class);
        DB::flushQueryLog();
        DB::enableQueryLog();

        $first = $balances->asOn($company, null, $year, $to);
        $queriesAfterFirst = count(DB::getQueryLog());
        $second = $balances->asOn($company, null, $year, $to);
        $queriesAfterSecond = count(DB::getQueryLog());

        $this->assertGreaterThan(0, $first->count());
        $this->assertSame($first->count(), $second->count());
        $this->assertSame($queriesAfterFirst, $queriesAfterSecond, 'Second asOn() should hit request cache');

        $reports = new FinancialReports($balances);
        $tb = $reports->trialBalance($company, null, $year, $to);
        $bs = $reports->balanceSheet($company, null, $year, $to);

        $this->assertArrayHasKey('rows', $tb);
        $this->assertArrayHasKey('assets', $bs);
    }

    public function test_outstanding_paid_totals_are_memoized_per_request(): void
    {
        $company = $this->makeCompany();
        $year = $company->financialYears()->firstOrFail();
        $branch = $company->branches()->firstOrFail();

        $party = app(PartyService::class)->save($company, [
            'type' => 'customer',
            'name' => 'Outstanding Customer',
            'opening_balance' => '0.00',
            'opening_balance_type' => 'debit',
            'is_active' => true,
        ]);

        $bill = Bill::query()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'financial_year_id' => $year->id,
            'ledger_id' => $party->ledger_id,
            'voucher_entry_id' => null,
            'bill_number' => 'PERF-1',
            'bill_date' => $year->start_date->toDateString(),
            'due_date' => $year->start_date->copy()->addDays(30)->toDateString(),
            'original_amount' => '1000.00',
            'side' => OpeningBalanceType::Debit,
            'is_opening' => true,
        ]);

        $voucher = Voucher::query()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'financial_year_id' => $year->id,
            'voucher_type' => VoucherType::Receipt,
            'voucher_number' => 'RCPT-PERF-1',
            'voucher_date' => $year->start_date->copy()->addDay()->toDateString(),
            'status' => VoucherStatus::Posted,
            'total_debit' => '400.00',
            'total_credit' => '400.00',
            'posted_at' => now(),
        ]);

        BillAllocation::query()->create([
            'company_id' => $company->id,
            'bill_id' => $bill->id,
            'voucher_id' => $voucher->id,
            'ledger_id' => $party->ledger_id,
            'amount' => '400.00',
        ]);

        $service = app(BillAllocationService::class);
        $asOf = $year->end_date->toDateString();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $paidFirst = $service->paidCentsByBill($company->id, $asOf);
        $afterFirst = count(DB::getQueryLog());
        $paidSecond = $service->paidCentsByBill($company->id, $asOf);
        $afterSecond = count(DB::getQueryLog());

        $this->assertSame(Money::cents('400.00'), $paidFirst[$bill->id] ?? 0);
        $this->assertSame($paidFirst, $paidSecond);
        $this->assertSame($afterFirst, $afterSecond, 'posted allocations should be memoized');
        $this->assertSame(Money::cents('600.00'), $service->outstandingCents($bill, $asOf));
    }
}
