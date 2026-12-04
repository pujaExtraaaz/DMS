<?php

namespace Tests\Feature\Purchasing;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Purchasing\Models\DebitNote;
use App\Domains\Purchasing\Models\PurchaseInvoice;
use App\Domains\Purchasing\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DebitNoteLinkedInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Company $company;
    protected Customer $supplierMulti;
    protected Customer $supplierSingle;
    protected PurchaseInvoice $piMulti1;
    protected PurchaseInvoice $piMulti2;
    protected PurchaseInvoice $piMultiCancelled;
    protected PurchaseInvoice $piSingle;
    protected Product $product;
    protected Uom $uom;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($role);

        $this->company = Company::create([
            'name' => 'Test Trading Co',
            'code' => 'TTC-01',
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->adminUser->update(['company_id' => $this->company->id]);

        FinancialYear::create([
            'company_id' => $this->company->id,
            'name' => 'FY 2026-27',
            'starts_on' => now()->subMonths(6)->toDateString(),
            'ends_on' => now()->addMonths(6)->toDateString(),
            'is_current' => true,
            'is_closed' => false,
        ]);

        $customerType = CustomerType::create([
            'name' => 'Vendor',
            'code' => 'VND-01',
            'is_active' => true,
        ]);

        $this->supplierMulti = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Multi Invoice Vendor',
            'code' => 'SUP-M1',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'is_active' => true,
        ]);

        $this->supplierSingle = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Single Invoice Vendor',
            'code' => 'SUP-S1',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'is_active' => true,
        ]);

        $this->piMulti1 = PurchaseInvoice::create([
            'company_id' => $this->company->id,
            'supplier_id' => $this->supplierMulti->id,
            'invoice_no' => 'PINV-2026-101',
            'invoice_number' => 'PINV-INT-101',
            'supplier_invoice_no' => 'ITISEG0226104958',
            'supplier_invoice_number' => 'ITISEG0226104958',
            'invoice_date' => '2026-11-10',
            'total_amount' => 10000.00,
            'grand_total' => 10000.00,
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        $this->piMulti2 = PurchaseInvoice::create([
            'company_id' => $this->company->id,
            'supplier_id' => $this->supplierMulti->id,
            'invoice_no' => 'PINV-2026-102',
            'supplier_invoice_no' => 'VEND-BILL-202',
            'invoice_date' => '2026-11-15',
            'total_amount' => 5000.00,
            'grand_total' => 5000.00,
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        // Partial payment of 3000 against piMulti1 -> outstanding = 7000
        SupplierPayment::create([
            'company_id' => $this->company->id,
            'payment_no' => 'SPAY-001',
            'supplier_id' => $this->supplierMulti->id,
            'purchase_invoice_id' => $this->piMulti1->id,
            'payment_date' => '2026-11-12',
            'amount' => 3000.00,
            'payment_mode' => 'bank',
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        // Cancelled invoice must be excluded
        $this->piMultiCancelled = PurchaseInvoice::create([
            'company_id' => $this->company->id,
            'supplier_id' => $this->supplierMulti->id,
            'invoice_no' => 'PINV-2026-CANCEL',
            'invoice_date' => '2026-11-16',
            'total_amount' => 2000.00,
            'grand_total' => 2000.00,
            'status' => 'cancelled',
            'created_by' => $this->adminUser->id,
        ]);

        $this->piSingle = PurchaseInvoice::create([
            'company_id' => $this->company->id,
            'supplier_id' => $this->supplierSingle->id,
            'invoice_no' => 'PINV-SINGLE-01',
            'supplier_invoice_no' => 'SUP-REF-999',
            'invoice_date' => '2026-11-20',
            'total_amount' => 8000.00,
            'grand_total' => 8000.00,
            'status' => 'posted',
            'created_by' => $this->adminUser->id,
        ]);

        $this->uom = Uom::create([
            'name' => 'Piece',
            'code' => 'PCS',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Test Item',
            'sku' => 'TST-ITM',
            'serial_no' => 'SER-TST-ITM',
            'base_uom_id' => $this->uom->id,
            'is_active' => true,
        ]);
    }

    public function test_supplier_purchase_invoices_endpoint_returns_eligible_invoices_with_all_refs_and_balances(): void
    {
        // Supplier with multiple invoices (excludes cancelled)
        $resMulti = $this->actingAs($this->adminUser)
            ->getJson(route('purchasing.debit-notes.supplier-purchase-invoices', $this->supplierMulti));

        $resMulti->assertStatus(200);
        $invoices = $resMulti->json('invoices');
        $this->assertCount(2, $invoices);

        $first = collect($invoices)->firstWhere('id', (string) $this->piMulti1->id);
        $this->assertNotNull($first);
        $this->assertStringContainsString('ITISEG0226104958', $first['label']);
        $this->assertStringContainsString('PINV-INT-101', $first['label']);
        $this->assertEquals(7000.0, (float) $first['outstanding_amount']);

        // Cancelled invoice excluded
        $this->assertNull(collect($invoices)->firstWhere('id', (string) $this->piMultiCancelled->id));

        // Supplier with single invoice
        $resSingle = $this->actingAs($this->adminUser)
            ->getJson(route('purchasing.debit-notes.supplier-purchase-invoices', $this->supplierSingle));

        $resSingle->assertStatus(200);
        $singleList = $resSingle->json('invoices');
        $this->assertCount(1, $singleList);
        $this->assertEquals((string) $this->piSingle->id, $singleList[0]['id']);
    }

    public function test_search_by_complete_and_partial_invoice_numbers_across_all_fields(): void
    {
        // Complete supplier invoice number
        $resComplete = $this->actingAs($this->adminUser)
            ->getJson(route('purchasing.debit-notes.supplier-purchase-invoices', [
                'supplier' => $this->supplierMulti,
                'q' => 'ITISEG0226104958',
            ]));
        $resComplete->assertStatus(200);
        $this->assertCount(1, $resComplete->json('invoices'));
        $this->assertEquals((string) $this->piMulti1->id, $resComplete->json('invoices.0.id'));

        // Partial supplier invoice number
        $resPartial = $this->actingAs($this->adminUser)
            ->getJson(route('purchasing.debit-notes.supplier-purchase-invoices', [
                'supplier' => $this->supplierMulti,
                'q' => '104958',
            ]));
        $resPartial->assertStatus(200);
        $this->assertCount(1, $resPartial->json('invoices'));
        $this->assertEquals((string) $this->piMulti1->id, $resPartial->json('invoices.0.id'));

        // Internal invoice number
        $resInternal = $this->actingAs($this->adminUser)
            ->getJson(route('purchasing.debit-notes.supplier-purchase-invoices', [
                'supplier' => $this->supplierMulti,
                'q' => 'PINV-INT-101',
            ]));
        $resInternal->assertStatus(200);
        $this->assertCount(1, $resInternal->json('invoices'));
    }

    public function test_debit_note_creation_links_valid_invoice_and_blocks_mismatched_or_cancelled_invoice(): void
    {
        // Mismatched supplier & invoice rejected
        $mismatch = $this->actingAs($this->adminUser)
            ->post(route('purchasing.debit-notes.store'), [
                'supplier_id' => $this->supplierSingle->id,
                'purchase_invoice_id' => $this->piMulti1->id,
                'debit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 1,
                        'unit_cost' => 100,
                    ],
                ],
            ]);
        $mismatch->assertSessionHasErrors('purchase_invoice_id');

        // Cancelled invoice rejected
        $cancelled = $this->actingAs($this->adminUser)
            ->post(route('purchasing.debit-notes.store'), [
                'supplier_id' => $this->supplierMulti->id,
                'purchase_invoice_id' => $this->piMultiCancelled->id,
                'debit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 1,
                        'unit_cost' => 100,
                    ],
                ],
            ]);
        $cancelled->assertSessionHasErrors('purchase_invoice_id');

        // Valid supplier + linked invoice succeeds
        $valid = $this->actingAs($this->adminUser)
            ->post(route('purchasing.debit-notes.store'), [
                'supplier_id' => $this->supplierMulti->id,
                'purchase_invoice_id' => $this->piMulti1->id,
                'debit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 1,
                        'unit_cost' => 500,
                    ],
                ],
            ]);
        $dn = DebitNote::first();
        $this->assertNotNull($dn);
        $valid->assertRedirect(route('purchasing.debit-notes.show', $dn));
        $this->assertEquals($this->piMulti1->id, $dn->purchase_invoice_id);
        $this->assertEquals($this->supplierMulti->id, $dn->supplier_id);
    }

    public function test_debit_note_create_form_preloads_invoices_when_supplier_is_preselected(): void
    {
        $this->actingAs($this->adminUser)
            ->get(route('purchasing.debit-notes.create', ['supplier_id' => $this->supplierMulti->id]))
            ->assertStatus(200)
            ->assertSee('ITISEG0226104958')
            ->assertSee('PINV-INT-101')
            ->assertDontSee('PINV-2026-CANCEL')
            ->assertDontSee('PINV-SINGLE-01');
    }
}
