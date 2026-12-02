<?php

namespace Tests\Feature\Purchasing;

use App\Domains\Banking\Models\OdAccount;
use App\Domains\Master\Models\Customer;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Purchasing\Models\SupplierPayable;
use App\Domains\Purchasing\Models\SupplierPayment;
use App\Domains\Sync\Handlers\BankAccountSync;
use App\Domains\Sync\Handlers\SupplierPaymentSync;
use App\Domains\Sync\Support\BooksCompany;
use App\Domains\Sync\Support\SyncLinks;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tally\Models\BankAccount;
use Tally\Models\Voucher;
use Tests\TestCase;

class SupplierPaymentBankAccountTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected Company $otherCompany;
    protected User $user;
    protected Customer $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

        $this->company = Company::create([
            'name' => 'Avit Digital Systems',
            'code' => 'ADS-01',
            'is_active' => true,
            'bank_name' => 'HDFC Bank',
            'bank_account_no' => '50200012345678',
            'bank_ifsc' => 'HDFC0001234',
            'upi_id' => 'avit@hdfcbank',
            'additional_details' => [
                'bank_accounts' => [
                    [
                        'bank_name' => 'ICICI Bank',
                        'bank_account_no' => '000405987654',
                        'bank_ifsc' => 'ICIC0000004',
                    ],
                ],
            ],
        ]);

        $this->otherCompany = Company::create([
            'name' => 'Other Corp',
            'code' => 'OTH-01',
            'is_active' => true,
            'bank_name' => 'Axis Bank',
            'bank_account_no' => '918020099998888',
            'bank_ifsc' => 'UTIB0000123',
        ]);

        Branch::create([
            'company_id' => $this->company->id,
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'is_active' => true,
        ]);

        FinancialYear::create([
            'company_id' => $this->company->id,
            'name' => '2026-27',
            'starts_on' => '2026-04-01',
            'ends_on' => '2027-03-31',
            'is_active' => true,
            'is_closed' => false,
        ]);

        BooksCompany::ensureForOrganization($this->company);

        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
        ]);
        $this->user->assignRole($role);

        $this->supplier = Customer::create([
            'company_id' => $this->company->id,
            'code' => 'SUP-001',
            'name' => 'Test Supplier Pvt Ltd',
            'party_type' => 'supplier',
            'is_active' => true,
        ]);

        SupplierPayable::create([
            'supplier_id' => $this->supplier->id,
            'type' => 'invoice',
            'debit' => 25000,
            'credit' => 0,
            'balance' => 25000,
            'notes' => 'Opening supplier payable',
        ]);
    }

    public function test_create_form_displays_active_company_bank_accounts_and_excludes_other_companies_and_inactive(): void
    {
        OdAccount::create([
            'company_id' => $this->company->id,
            'account_number' => '50200012345678',
            'bank_name' => 'HDFC Bank',
            'effective_from' => '2026-04-01',
            'status' => 'active',
        ]);

        OdAccount::create([
            'company_id' => $this->company->id,
            'account_number' => '000405987654',
            'bank_name' => 'ICICI Bank',
            'effective_from' => '2026-04-01',
            'status' => 'inactive',
        ]);

        OdAccount::create([
            'company_id' => $this->company->id,
            'account_number' => '601000445566',
            'bank_name' => 'SBI OD Account',
            'effective_from' => '2026-04-01',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->get(route('purchasing.supplier-payments.create'));

        $response->assertOk();
        $response->assertSee('Hdfc Bank', false);
        $response->assertSee('5678', false);
        $response->assertSee('Sbi OD Account', false);
        $response->assertSee('5566', false);
        $response->assertDontSee('000405987654', false);
        $response->assertDontSee('Axis Bank', false);
    }

    public function test_create_form_shows_setup_message_when_no_bank_accounts_configured(): void
    {
        $this->company->odAccounts()->delete();
        $this->company->update([
            'bank_name' => null,
            'bank_account_no' => null,
            'bank_ifsc' => null,
            'upi_id' => null,
            'additional_details' => null,
        ]);

        $response = $this->actingAs($this->user)->get(route('purchasing.supplier-payments.create'));

        $response->assertOk();
        $response->assertSee('No active company bank accounts configured.', false);
        $response->assertSee(route('organization.company-profile'), false);
    }

    public function test_bank_method_requires_bank_account_and_transaction_reference_and_rejects_other_company_account(): void
    {
        // 1. Bank without bank_account_no
        $this->actingAs($this->user)
            ->post(route('purchasing.supplier-payments.store'), [
                'supplier_id' => $this->supplier->id,
                'payment_date' => '2026-11-30',
                'amount' => 5000,
                'method' => 'bank',
                'reference_no' => 'UTR12345',
            ])
            ->assertSessionHasErrors('bank_account_no');

        // 2. Bank without transaction reference
        $this->actingAs($this->user)
            ->post(route('purchasing.supplier-payments.store'), [
                'supplier_id' => $this->supplier->id,
                'payment_date' => '2026-11-30',
                'amount' => 5000,
                'method' => 'bank',
                'bank_account_no' => '50200012345678',
            ])
            ->assertSessionHasErrors('reference_no');

        // 9. Invalid / other company bank account
        $this->actingAs($this->user)
            ->post(route('purchasing.supplier-payments.store'), [
                'supplier_id' => $this->supplier->id,
                'payment_date' => '2026-11-30',
                'amount' => 5000,
                'method' => 'bank',
                'bank_account_no' => '918020099998888',
                'reference_no' => 'UTR12345',
            ])
            ->assertSessionHasErrors('bank_account_no');
    }

    public function test_cheque_method_requires_bank_account_cheque_number_and_cheque_date_and_saves_when_valid(): void
    {
        // 4. Cheque without cheque_number
        $this->actingAs($this->user)
            ->post(route('purchasing.supplier-payments.store'), [
                'supplier_id' => $this->supplier->id,
                'payment_date' => '2026-11-30',
                'amount' => 420,
                'method' => 'cheque',
                'bank_account_no' => '50200012345678',
                'cheque_date' => '2026-11-30',
            ])
            ->assertSessionHasErrors('cheque_number');

        // 5. Cheque without cheque_date
        $this->actingAs($this->user)
            ->post(route('purchasing.supplier-payments.store'), [
                'supplier_id' => $this->supplier->id,
                'payment_date' => '2026-11-30',
                'amount' => 420,
                'method' => 'cheque',
                'bank_account_no' => '50200012345678',
                'cheque_number' => 'CHQ-001122',
            ])
            ->assertSessionHasErrors('cheque_date');

        // 6. Cheque with all required details
        $response = $this->actingAs($this->user)
            ->post(route('purchasing.supplier-payments.store'), [
                'supplier_id' => $this->supplier->id,
                'payment_date' => '2026-11-30',
                'amount' => 420,
                'method' => 'cheque',
                'bank_account_no' => '50200012345678',
                'cheque_number' => 'CHQ-001122',
                'cheque_date' => '2026-12-05',
                'notes' => 'Cheque payment',
            ]);

        $response->assertSessionHasNoErrors();
        $payment = SupplierPayment::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('purchasing.supplier-payments.show', $payment));
        $this->assertSame('50200012345678', $payment->bank_account_no);
        $this->assertSame('CHQ-001122', $payment->cheque_number);
        $this->assertSame('2026-12-05', $payment->cheque_date?->toDateString());

        $this->actingAs($this->user)
            ->get(route('purchasing.supplier-payments.show', $payment))
            ->assertOk()
            ->assertSee('CHQ-001122', false)
            ->assertSee('05 Dec 2026', false);
    }

    public function test_upi_method_requires_reference_and_works_without_cheque_details(): void
    {
        $this->actingAs($this->user)
            ->post(route('purchasing.supplier-payments.store'), [
                'supplier_id' => $this->supplier->id,
                'payment_date' => '2026-11-30',
                'amount' => 750,
                'method' => 'upi',
            ])
            ->assertSessionHasErrors(['reference_no', 'upi_id']);

        $response = $this->actingAs($this->user)
            ->post(route('purchasing.supplier-payments.store'), [
                'supplier_id' => $this->supplier->id,
                'payment_date' => '2026-11-30',
                'amount' => 750,
                'method' => 'upi',
                'upi_id' => 'avit@hdfcbank',
                'reference_no' => 'UPI-634598123456',
            ]);

        $response->assertSessionHasNoErrors();
        $payment = SupplierPayment::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('purchasing.supplier-payments.show', $payment));
        $this->assertSame('UPI-634598123456', $payment->reference_no);
        $this->assertSame('50200012345678', $payment->bank_account_no);
        $this->assertNull($payment->cheque_number);
        $this->assertNull($payment->cheque_date);
    }

    public function test_saving_bank_payment_persists_bank_account_updates_payable_and_syncs_selected_bank_ledger(): void
    {
        $odAccount = OdAccount::create([
            'company_id' => $this->company->id,
            'account_number' => '000405987654',
            'bank_name' => 'ICICI Bank',
            'ifsc_code' => 'ICIC0000004',
            'effective_from' => '2026-04-01',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('purchasing.supplier-payments.store'), [
                'supplier_id' => $this->supplier->id,
                'payment_date' => '2026-11-30',
                'amount' => 10000,
                'method' => 'bank',
                'bank_account_no' => '000405987654',
                'reference_no' => 'NEFT-998877',
                'notes' => 'Paid via ICICI Bank',
            ]);

        $response->assertSessionHasNoErrors();
        $payment = SupplierPayment::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('purchasing.supplier-payments.show', $payment));

        $this->assertSame($odAccount->id, $payment->od_account_id);
        $this->assertSame('000405987654', $payment->bank_account_no);
        $this->assertSame('Icici Bank', $payment->bank_name);

        // Supplier payable balance reduced from 25000 to 15000
        $latestBalance = (float) SupplierPayable::query()
            ->where('supplier_id', $this->supplier->id)
            ->orderByDesc('id')
            ->value('balance');
        $this->assertSame(15000.0, $latestBalance);

        // Show page displays selected bank account
        $this->actingAs($this->user)
            ->get(route('purchasing.supplier-payments.show', $payment))
            ->assertOk()
            ->assertSee('Icici Bank', false)
            ->assertSee('7654', false);

        // Books sync created exactly 1 voucher credited to the selected ICICI Bank ledger
        app(SupplierPaymentSync::class)->push($payment);
        $voucherId = SyncLinks::acctId(SupplierPaymentSync::KEY, $payment);
        $this->assertNotNull($voucherId);
        $this->assertSame(1, Voucher::query()->count());

        $booksBankId = SyncLinks::acctId(BankAccountSync::KEY, $odAccount);
        $booksBank = BankAccount::query()->find($booksBankId);
        $this->assertNotNull($booksBank);

        $voucher = Voucher::with('entries')->findOrFail($voucherId);
        $creditEntry = $voucher->entries->firstWhere('credit', '>', 0);
        $this->assertNotNull($creditEntry);
        $this->assertSame($booksBank->ledger_id, $creditEntry->ledger_id);
        $this->assertSame('10000.00', number_format((float) $creditEntry->credit, 2, '.', ''));
    }

    public function test_cash_payment_succeeds_without_bank_account_and_clears_stale_bank_fields(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('purchasing.supplier-payments.store'), [
                'supplier_id' => $this->supplier->id,
                'payment_date' => '2026-11-30',
                'amount' => 2500,
                'method' => 'cash',
                'bank_account_no' => '50200012345678',
                'notes' => 'Cash payment',
            ]);

        $response->assertSessionHasNoErrors();
        $payment = SupplierPayment::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('purchasing.supplier-payments.show', $payment));
        $this->assertNull($payment->od_account_id);
        $this->assertNull($payment->bank_account_no);
        $this->assertNull($payment->bank_name);
    }
}
