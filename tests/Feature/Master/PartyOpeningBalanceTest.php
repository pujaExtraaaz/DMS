<?php

namespace Tests\Feature\Master;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\PartyOpeningBalanceAudit;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Payment\Models\OutstandingLedger;
use App\Domains\Purchasing\Models\SupplierPayable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PartyOpeningBalanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

        $this->company = Company::create([
            'name' => 'Avit Digital Systems',
            'code' => 'ADS-01',
            'is_active' => true,
        ]);

        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
        ]);
        $this->user->assignRole($role);

        FinancialYear::create([
            'company_id' => $this->company->id,
            'name' => 'FY 2026-27',
            'starts_on' => '2026-04-01',
            'ends_on' => '2027-03-31',
            'is_current' => true,
            'is_closed' => false,
        ]);
    }

    public function test_create_sundry_debtor_and_creditor_with_opening_balances_and_verify_reports(): void
    {
        // 1 & 2: Sundry Debtor with ₹50,000 opening balance -> Dr
        $debtorRes = $this->actingAs($this->user)->post(route('masters.customers.store'), [
            'name' => 'Alpha Debtor Ltd',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'opening_balance' => '50000',
            'opening_balance_type' => 'credit', // tampered value must be ignored; Debtor is always Debit
            'opening_balance_date' => '2026-04-01',
            'opening_balance_remarks' => 'Carried forward FY 25-26',
            'is_active' => '1',
        ]);
        $debtorRes->assertRedirect(route('masters.customers.index'));

        $debtor = Customer::where('name', 'Alpha Debtor Ltd')->firstOrFail();
        $this->assertEquals(50000.00, (float) $debtor->opening_balance);
        $this->assertSame('debit', $debtor->opening_balance_type);
        $this->assertSame('Dr', $debtor->openingBalanceIndicator());

        // OutstandingLedger posted as Debit 50,000
        $ol = OutstandingLedger::where('customer_id', $debtor->id)->first();
        $this->assertNotNull($ol);
        $this->assertSame('opening_balance', $ol->type);
        $this->assertEquals(50000.00, (float) $ol->debit);
        $this->assertEquals(0.00, (float) $ol->credit);
        $this->assertEquals(50000.00, (float) $ol->balance);

        // 3 & 4: Sundry Creditor with ₹30,000 opening balance -> Cr
        $creditorRes = $this->actingAs($this->user)->post(route('masters.customers.store'), [
            'name' => 'Beta Creditor Pvt Ltd',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'opening_balance' => '30000',
            'opening_balance_type' => 'debit', // tampered value must be ignored; Creditor is always Credit
            'opening_balance_date' => '2026-04-01',
            'opening_balance_remarks' => 'Supplier opening balance',
            'is_active' => '1',
        ]);
        $creditorRes->assertRedirect(route('masters.customers.index'));

        $creditor = Customer::where('name', 'Beta Creditor Pvt Ltd')->firstOrFail();
        $this->assertEquals(30000.00, (float) $creditor->opening_balance);
        $this->assertSame('credit', $creditor->opening_balance_type);
        $this->assertSame('Cr', $creditor->openingBalanceIndicator());

        // SupplierPayable posted as Credit 30,000
        $sp = SupplierPayable::where('supplier_id', $creditor->id)->first();
        $this->assertNotNull($sp);
        $this->assertSame('opening_balance', $sp->type);
        $this->assertEquals(0.00, (float) $sp->debit);
        $this->assertEquals(30000.00, (float) $sp->credit);
        $this->assertEquals(30000.00, (float) $sp->balance);

        // Show & Index display Dr / Cr indicators
        $showDebtor = $this->actingAs($this->user)->get(route('masters.customers.show', $debtor));
        $showDebtor->assertOk()->assertSee('50,000.00')->assertSee('Dr');

        $showCreditor = $this->actingAs($this->user)->get(route('masters.customers.show', $creditor));
        $showCreditor->assertOk()->assertSee('30,000.00')->assertSee('Cr');

        $indexRes = $this->actingAs($this->user)->get(route('masters.customers.index'));
        $indexRes->assertOk()->assertSee('50,000.00')->assertSee('30,000.00');

        // 7: Trial Balance remains balanced & does NOT affect Sales or Purchases
        $tbRes = $this->actingAs($this->user)->get(route('reports.trial-balance', [
            'date_from' => '2026-04-01',
            'date_to' => '2026-11-30',
        ]));
        $tbRes->assertOk();
        $tbRows = $tbRes->viewData('rows');
        $tbTotals = $tbRes->viewData('totals');
        $this->assertEquals((float) $tbTotals['debit'], (float) $tbTotals['credit']);
        $this->assertEquals(50000.0, (float) $tbRows->firstWhere('ledger', 'Trade Receivables')['debit']);
        $this->assertEquals(30000.0, (float) $tbRows->firstWhere('ledger', 'Trade Payables')['credit']);
        $this->assertEquals(0.0, (float) $tbRows->firstWhere('ledger', 'Sales Revenue')['credit']);
        $this->assertEquals(0.0, (float) $tbRows->firstWhere('ledger', 'Purchases')['debit']);

        // 8: Balance Sheet & Party Ledgers
        $bsRes = $this->actingAs($this->user)->get(route('reports.balance-sheet', ['as_of' => now()->toDateString()]));
        $bsRes->assertOk();
        $bsSummary = $bsRes->viewData('summary');
        $this->assertEquals(50000.0, (float) $bsSummary['receivables']);
        $this->assertEquals(30000.0, (float) $bsSummary['payables']);

        // Customer Ledger shows 50,000 as Opening Balance and 0 current-period transactions
        $ledgerRes = $this->actingAs($this->user)->get(route('reports.party-statement', [
            'customer_id' => $debtor->id,
            'date_from' => '2026-04-01',
            'date_to' => '2026-11-30',
        ]));
        $ledgerRes->assertOk();
        $this->assertEquals(50000.0, (float) $ledgerRes->viewData('opening'));
        $this->assertCount(0, $ledgerRes->viewData('entries'));
        $this->assertEquals(50000.0, (float) $ledgerRes->viewData('closing'));
    }

    public function test_edit_opening_balance_change_party_type_no_duplicates_and_closed_fy_lock(): void
    {
        $this->actingAs($this->user)->post(route('masters.customers.store'), [
            'name' => 'Editable Party',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'opening_balance' => '50000',
            'opening_balance_date' => '2026-04-01',
            'opening_balance_remarks' => 'Initial opening',
            'is_active' => '1',
        ]);

        $party = Customer::where('name', 'Editable Party')->firstOrFail();

        // 9: Re-saving without changing opening balance must NOT create duplicate entries
        $this->actingAs($this->user)->put(route('masters.customers.update', $party), [
            'name' => 'Editable Party',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'opening_balance' => '50000',
            'opening_balance_date' => '2026-04-01',
            'opening_balance_remarks' => 'Initial opening',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame(1, OutstandingLedger::where('customer_id', $party->id)->count());
        $this->assertSame(1, PartyOpeningBalanceAudit::where('customer_id', $party->id)->count());

        // 5: Update amount from 50,000 to 65,000 -> reverses 50k, posts 65k, logs audit
        $this->actingAs($this->user)->put(route('masters.customers.update', $party), [
            'name' => 'Editable Party',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'opening_balance' => '65000',
            'opening_balance_date' => '2026-04-01',
            'opening_balance_remarks' => 'Revised opening',
            'is_active' => '1',
        ])->assertRedirect();

        $party->refresh();
        $this->assertEquals(65000.00, (float) $party->opening_balance);
        $this->assertEquals(65000.00, (float) OutstandingLedger::where('customer_id', $party->id)->orderByDesc('id')->value('balance'));
        $this->assertSame(2, PartyOpeningBalanceAudit::where('customer_id', $party->id)->count());

        // 6: Change Party Type from Sundry Debtors to Sundry Creditors -> reverses Receivable to 0, posts Payable Credit 65,000
        $this->actingAs($this->user)->put(route('masters.customers.update', $party), [
            'name' => 'Editable Party',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'opening_balance' => '65000',
            'opening_balance_date' => '2026-04-01',
            'opening_balance_remarks' => 'Switched to Creditor',
            'is_active' => '1',
        ])->assertRedirect();

        $party->refresh();
        $this->assertSame('credit', $party->opening_balance_type);
        $this->assertEquals(0.00, (float) OutstandingLedger::where('customer_id', $party->id)->orderByDesc('id')->value('balance'));
        $this->assertEquals(65000.00, (float) SupplierPayable::where('supplier_id', $party->id)->orderByDesc('id')->value('balance'));

        // Closed Financial Year blocks editing opening balance
        FinancialYear::create([
            'company_id' => $this->company->id,
            'name' => 'FY 2025-26',
            'starts_on' => '2025-04-01',
            'ends_on' => '2026-03-31',
            'is_current' => false,
            'is_closed' => true,
        ]);

        $lockedRes = $this->actingAs($this->user)->put(route('masters.customers.update', $party), [
            'name' => 'Editable Party',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'opening_balance' => '40000',
            'opening_balance_date' => '2025-04-01',
            'is_active' => '1',
        ]);
        $lockedRes->assertSessionHasErrors('opening_balance_date');
    }
}
