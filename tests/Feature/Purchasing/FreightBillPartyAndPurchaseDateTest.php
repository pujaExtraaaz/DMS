<?php

namespace Tests\Feature\Purchasing;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Purchasing\Models\FreightBill;
use App\Domains\Purchasing\Models\LandedCost;
use App\Domains\Purchasing\Models\PurchaseInvoice;
use App\Domains\Purchasing\Models\PurchaseInvoiceItem;
use App\Domains\Purchasing\Services\LandedCostService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FreightBillPartyAndPurchaseDateTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Company $companyA;
    protected Company $companyB;
    protected Customer $supplierA1;
    protected Customer $supplierA2;
    protected Customer $inactiveSupplierA;
    protected Customer $debtorA;
    protected Customer $supplierB;
    protected PurchaseInvoice $invoiceA1;
    protected PurchaseInvoice $invoiceA2;
    protected Product $product;
    protected Uom $uom;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($role);

        $this->companyA = Company::create([
            'name' => 'Alpha Trading Co',
            'code' => 'ALP-01',
            'is_active' => true,
        ]);

        $this->companyB = Company::create([
            'name' => 'Beta Enterprises',
            'code' => 'BET-01',
            'is_active' => true,
        ]);

        $this->adminUser->update(['company_id' => $this->companyA->id]);

        FinancialYear::create([
            'company_id' => $this->companyA->id,
            'name' => 'FY 2026-27',
            'starts_on' => now()->subMonths(6)->toDateString(),
            'ends_on' => now()->addMonths(6)->toDateString(),
            'is_current' => true,
            'is_closed' => false,
        ]);

        $branch = Branch::create([
            'company_id' => $this->companyA->id,
            'name' => 'Main Branch',
            'code' => 'MB-01',
            'is_active' => true,
        ]);

        Warehouse::create([
            'company_id' => $this->companyA->id,
            'branch_id' => $branch->id,
            'name' => 'Central Hub',
            'code' => 'WH-HUB',
            'is_active' => true,
        ]);

        $customerType = CustomerType::create([
            'name' => 'Standard Party',
            'code' => 'STD-01',
            'is_active' => true,
        ]);

        $this->supplierA1 = Customer::create([
            'company_id' => $this->companyA->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Apex Suppliers Pvt Ltd',
            'code' => 'SUP-A1',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'is_active' => true,
        ]);

        $this->supplierA2 = Customer::create([
            'company_id' => $this->companyA->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Zenith Distributors',
            'code' => 'SUP-A2',
            'party_type' => Customer::PARTY_TYPE_BOTH,
            'is_active' => true,
        ]);

        $this->inactiveSupplierA = Customer::create([
            'company_id' => $this->companyA->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Dormant Vendor',
            'code' => 'SUP-INACT',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'is_active' => false,
        ]);

        $this->debtorA = Customer::create([
            'company_id' => $this->companyA->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Retail Buyer Only',
            'code' => 'CUST-DEBT',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'is_active' => true,
        ]);

        $this->supplierB = Customer::create([
            'company_id' => $this->companyB->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Other Company Supplier',
            'code' => 'SUP-B1',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'is_active' => true,
        ]);

        $this->invoiceA1 = PurchaseInvoice::create([
            'company_id' => $this->companyA->id,
            'supplier_id' => $this->supplierA1->id,
            'invoice_no' => 'PINV-A-001',
            'invoice_date' => '2026-10-12',
            'subtotal' => 10000.00,
            'total_amount' => 10000.00,
            'grand_total' => 10000.00,
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        $this->invoiceA2 = PurchaseInvoice::create([
            'company_id' => $this->companyA->id,
            'supplier_id' => $this->supplierA2->id,
            'invoice_no' => 'PINV-A-002',
            'invoice_date' => '2026-10-20',
            'subtotal' => 20000.00,
            'total_amount' => 20000.00,
            'grand_total' => 20000.00,
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        $this->uom = Uom::create([
            'name' => 'Piece',
            'code' => 'PCS',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'company_id' => $this->companyA->id,
            'name' => 'Widget X',
            'sku' => 'WID-X',
            'serial_no' => 'SER-WID-X',
            'base_uom_id' => $this->uom->id,
            'is_active' => true,
        ]);

        PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $this->invoiceA1->id,
            'product_id' => $this->product->id,
            'uom_id' => $this->uom->id,
            'quantity' => 10,
            'unit_cost' => 1000,
            'line_total' => 10000,
        ]);
    }

    public function test_can_create_freight_bill_with_manual_party_and_purchase_date(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('purchasing.freight-bills.store'), [
                'bill_date' => '2026-11-05',
                'party_id' => $this->supplierA1->id,
                'purchase_date' => '2026-11-01',
                'transporter_name' => 'BlueDart',
                'vehicle_no' => 'MH-12-CD-1111',
                'lr_no' => 'LR-101',
                'amount' => 1500,
                'tax_amount' => 270,
                'allocation_basis' => 'value',
            ]);

        $bill = FreightBill::first();
        $this->assertNotNull($bill);
        $response->assertRedirect(route('purchasing.freight-bills.show', $bill));

        $this->assertEquals($this->supplierA1->id, $bill->party_id);
        $this->assertEquals('2026-11-01', $bill->purchase_date->toDateString());
        $this->assertEquals('2026-11-05', $bill->bill_date->toDateString());
        $this->assertEquals($this->supplierA1->name, $bill->party->name);
    }

    public function test_can_create_freight_bill_linked_to_purchase_invoice_with_auto_synced_party_and_date(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('purchasing.freight-bills.store'), [
                'bill_date' => '2026-10-15',
                'purchase_invoice_id' => $this->invoiceA1->id,
                'transporter_name' => 'Gati',
                'amount' => 2000,
                'tax_amount' => 0,
                'allocation_basis' => 'value',
            ]);

        $bill = FreightBill::first();
        $this->assertNotNull($bill);
        $response->assertRedirect(route('purchasing.freight-bills.show', $bill));

        $this->assertEquals($this->supplierA1->id, $bill->party_id);
        $this->assertEquals('2026-10-12', $bill->purchase_date->toDateString());
    }

    public function test_prevents_mismatched_party_or_purchase_date_when_invoice_is_linked(): void
    {
        $mismatchParty = $this->actingAs($this->adminUser)
            ->post(route('purchasing.freight-bills.store'), [
                'bill_date' => '2026-10-15',
                'party_id' => $this->supplierA2->id,
                'purchase_date' => '2026-10-12',
                'purchase_invoice_id' => $this->invoiceA1->id,
                'amount' => 2000,
                'allocation_basis' => 'value',
            ]);

        $mismatchParty->assertSessionHasErrors('party_id');

        $mismatchDate = $this->actingAs($this->adminUser)
            ->post(route('purchasing.freight-bills.store'), [
                'bill_date' => '2026-10-15',
                'party_id' => $this->supplierA1->id,
                'purchase_date' => '2026-10-99' === '2026-10-99' ? '2026-10-01' : '2026-10-01',
                'purchase_invoice_id' => $this->invoiceA1->id,
                'amount' => 2000,
                'allocation_basis' => 'value',
            ]);

        $mismatchDate->assertSessionHasErrors('purchase_date');
    }

    public function test_changing_linked_purchase_invoice_on_update_synchronizes_party_and_purchase_date(): void
    {
        $bill = FreightBill::create([
            'freight_no' => 'FRT-SYNC-01',
            'bill_date' => '2026-10-15',
            'party_id' => $this->supplierA1->id,
            'purchase_date' => '2026-10-12',
            'amount' => 1000,
            'total_amount' => 1000,
            'allocation_basis' => 'value',
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->put(route('purchasing.freight-bills.update', $bill), [
                'freight_no' => 'FRT-SYNC-01',
                'bill_date' => '2026-10-21',
                'purchase_invoice_id' => $this->invoiceA2->id,
                'amount' => 1200,
                'tax_amount' => 0,
                'allocation_basis' => 'value',
                'status' => 'posted',
            ]);

        $response->assertRedirect(route('purchasing.freight-bills.show', $bill));

        $bill->refresh();
        $this->assertEquals($this->supplierA2->id, $bill->party_id);
        $this->assertEquals('2026-10-20', $bill->purchase_date->toDateString());
    }

    public function test_mandatory_field_validation_and_company_party_filtering(): void
    {
        // Missing party_id and purchase_date when no invoice is linked
        $missingResponse = $this->actingAs($this->adminUser)
            ->post(route('purchasing.freight-bills.store'), [
                'bill_date' => '2026-11-05',
                'amount' => 1000,
                'allocation_basis' => 'value',
            ]);
        $missingResponse->assertSessionHasErrors(['party_id', 'purchase_date']);

        // Reject party from another company
        $otherCompanyResponse = $this->actingAs($this->adminUser)
            ->post(route('purchasing.freight-bills.store'), [
                'bill_date' => '2026-11-05',
                'party_id' => $this->supplierB->id,
                'purchase_date' => '2026-11-01',
                'amount' => 1000,
                'allocation_basis' => 'value',
            ]);
        $otherCompanyResponse->assertSessionHasErrors('party_id');

        // Reject inactive party
        $inactiveResponse = $this->actingAs($this->adminUser)
            ->post(route('purchasing.freight-bills.store'), [
                'bill_date' => '2026-11-05',
                'party_id' => $this->inactiveSupplierA->id,
                'purchase_date' => '2026-11-01',
                'amount' => 1000,
                'allocation_basis' => 'value',
            ]);
        $inactiveResponse->assertSessionHasErrors('party_id');

        // Verify create page lists all active parties (creditors, both, debtors) from Company A, excluding other companies and inactive
        $createPage = $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.create'));
        $createPage->assertStatus(200);
        $createPage->assertSee($this->supplierA1->name);
        $createPage->assertSee($this->supplierA1->code);
        $createPage->assertSee($this->supplierA2->name);
        $createPage->assertSee($this->debtorA->name);
        $createPage->assertDontSee($this->supplierB->name);
        $createPage->assertDontSee($this->inactiveSupplierA->name);
    }

    public function test_can_select_and_save_any_active_party_type_including_sundry_debtors_and_many_parties(): void
    {
        $customerType = CustomerType::first();
        for ($i = 1; $i <= 25; $i++) {
            Customer::create([
                'company_id' => $this->companyA->id,
                'customer_type_id' => $customerType->id,
                'name' => "Extra Party {$i}",
                'code' => sprintf('EXT-%03d', $i),
                'party_type' => $i % 2 === 0 ? Customer::PARTY_TYPE_SUNDRY_CREDITORS : Customer::PARTY_TYPE_SUNDRY_DEBTORS,
                'is_active' => true,
            ]);
        }

        $createPage = $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.create'));
        $createPage->assertStatus(200);
        $createPage->assertSee('Extra Party 1');
        $createPage->assertSee('EXT-001');
        $createPage->assertSee('Extra Party 25');
        $createPage->assertSee('EXT-025');

        $response = $this->actingAs($this->adminUser)
            ->post(route('purchasing.freight-bills.store'), [
                'bill_date' => '2026-11-05',
                'party_id' => $this->debtorA->id,
                'purchase_date' => '2026-11-02',
                'amount' => 1800,
                'allocation_basis' => 'value',
            ]);

        $bill = FreightBill::first();
        $this->assertNotNull($bill);
        $response->assertRedirect(route('purchasing.freight-bills.show', $bill));
        $this->assertEquals($this->debtorA->id, $bill->party_id);
        $this->assertEquals($this->debtorA->name, $bill->party->name);
    }

    public function test_historical_freight_bills_without_party_or_purchase_date_open_safely(): void
    {
        $historical = FreightBill::create([
            'freight_no' => 'FRT-HIST-01',
            'bill_date' => '2025-01-10',
            'transporter_name' => 'Old Carrier',
            'amount' => 500,
            'total_amount' => 500,
            'allocation_basis' => 'value',
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.index'))->assertStatus(200)->assertSee('FRT-HIST-01');
        $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.show', $historical))->assertStatus(200)->assertSee('FRT-HIST-01');
        $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.edit', $historical))->assertStatus(200)->assertSee('FRT-HIST-01');
    }

    public function test_listing_details_search_filters_and_exports_include_party_and_purchase_date(): void
    {
        $bill1 = FreightBill::create([
            'freight_no' => 'FRT-REG-01',
            'bill_date' => '2026-11-05',
            'party_id' => $this->supplierA1->id,
            'purchase_date' => '2026-11-01',
            'transporter_name' => 'Carrier One',
            'vehicle_no' => 'MH-12-AA-1111',
            'amount' => 1000,
            'total_amount' => 1000,
            'allocation_basis' => 'value',
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        $bill2 = FreightBill::create([
            'freight_no' => 'FRT-REG-02',
            'bill_date' => '2026-11-10',
            'party_id' => $this->supplierA2->id,
            'purchase_date' => '2026-10-15',
            'transporter_name' => 'Carrier Two',
            'vehicle_no' => 'MH-14-BB-2222',
            'amount' => 2000,
            'total_amount' => 2000,
            'allocation_basis' => 'value',
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        // Listing shows columns & values
        $indexRes = $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Party Name');
        $indexRes->assertSee('Purchase Date');
        $indexRes->assertSee('Vehicle No');
        $indexRes->assertSee($this->supplierA1->name);
        $indexRes->assertSee('01 Nov 2026');
        $indexRes->assertSee('MH-12-AA-1111');

        // Details page shows Party Name and Purchase Date
        $showRes = $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.show', $bill1));
        $showRes->assertStatus(200);
        $showRes->assertSee($this->supplierA1->name);
        $showRes->assertSee('01 Nov 2026');

        // Search by party name
        $searchRes = $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.index', ['search' => 'Zenith']));
        $searchRes->assertSee('FRT-REG-02')->assertDontSee('FRT-REG-01');

        // Filter by party_id
        $partyFilterRes = $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.index', ['party_id' => $this->supplierA1->id]));
        $partyFilterRes->assertSee('FRT-REG-01')->assertDontSee('FRT-REG-02');

        // Filter by purchase_date range
        $pDateFilterRes = $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.index', [
            'purchase_date_from' => '2026-10-25',
            'purchase_date_to' => '2026-11-05',
        ]));
        $pDateFilterRes->assertSee('FRT-REG-01')->assertDontSee('FRT-REG-02');
    }

    public function test_exports_include_party_and_purchase_date(): void
    {
        FreightBill::create([
            'freight_no' => 'FRT-EXP-01',
            'bill_date' => '2026-11-05',
            'party_id' => $this->supplierA1->id,
            'purchase_date' => '2026-11-01',
            'transporter_name' => 'Carrier One',
            'vehicle_no' => 'MH-12-AA-1111',
            'amount' => 1000,
            'total_amount' => 1000,
            'allocation_basis' => 'value',
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        // CSV Export includes Party Name and Purchase Date
        $csvRes = $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.index', ['export' => 'csv']));
        $csvRes->assertStatus(200);
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('Party Name', $csvContent);
        $this->assertStringContainsString('Purchase Date', $csvContent);
        $this->assertStringContainsString($this->supplierA1->name, $csvContent);
        $this->assertStringContainsString('2026-11-01', $csvContent);

        // XLSX Export succeeds
        $xlsxRes = $this->actingAs($this->adminUser)->get(route('purchasing.freight-bills.index', ['export' => 'xlsx']));
        $xlsxRes->assertStatus(200);
    }

    public function test_landed_cost_allocation_works_with_new_freight_bill_fields(): void
    {
        $bill = FreightBill::create([
            'freight_no' => 'FRT-LC-01',
            'bill_date' => '2026-10-15',
            'party_id' => $this->supplierA1->id,
            'purchase_date' => '2026-10-12',
            'amount' => 1000,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'allocation_basis' => 'value',
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        $landedCost = app(LandedCostService::class)->allocate([
            'landed_date' => '2026-10-15',
            'purchase_invoice_id' => $this->invoiceA1->id,
            'freight_bill_id' => $bill->id,
            'allocation_method' => 'value',
        ], $this->adminUser);

        $this->assertEquals(1, LandedCost::count());
        $this->assertEquals(1000.00, (float) $landedCost->total_additional_cost);
        $this->assertEquals('allocated', $bill->fresh()->status);
    }
}
