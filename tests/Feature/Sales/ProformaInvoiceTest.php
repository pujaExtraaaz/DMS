<?php

namespace Tests\Feature\Sales;

use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\ProformaInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProformaInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Company $company;
    protected Customer $intraCustomer;
    protected Customer $interCustomer;
    protected Uom $uom;
    protected Product $product5;
    protected Product $product18;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($role);

        $this->company = Company::create([
            'name' => 'Avit Digital Pvt Ltd',
            'code' => 'AVIT-01',
            'gstin' => '27AABCU9603R1ZM',
            'pan' => 'AABCU9603R',
            'state' => 'Maharashtra',
            'address' => '101 Tech Park, Pune',
            'pincode' => '411001',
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
            'name' => 'Dealer',
            'code' => 'DLR-01',
            'is_active' => true,
        ]);

        $this->intraCustomer = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Pune Retail Mart',
            'code' => 'CUST-PNQ-01',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'gstin' => '27AAACR5055K1Z5',
            'pan' => 'AAACR5055K',
            'state' => 'Maharashtra',
            'address' => 'FC Road, Pune',
            'is_active' => true,
        ]);

        $this->interCustomer = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Delhi Hardware Hub',
            'code' => 'CUST-DEL-01',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'gstin' => '07AAACR5055K1Z1',
            'pan' => 'AAACR5055K',
            'state' => 'Delhi',
            'address' => 'Connaught Place, New Delhi',
            'is_active' => true,
        ]);

        $this->uom = Uom::create([
            'name' => 'Piece',
            'code' => 'PCS',
            'is_active' => true,
        ]);

        $this->product5 = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Cable Pack 5%',
            'sku' => 'CAB-05',
            'serial_no' => 'SER-CAB-05',
            'hsn_code' => '8544',
            'base_uom_id' => $this->uom->id,
            'selling_price' => 100.00,
            'tax_rate' => 5.00,
            'is_active' => true,
        ]);

        $this->product18 = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Router Pro 18%',
            'sku' => 'RTR-18',
            'serial_no' => 'SER-RTR-18',
            'hsn_code' => '8517',
            'base_uom_id' => $this->uom->id,
            'selling_price' => 1000.00,
            'tax_rate' => 18.00,
            'is_active' => true,
        ]);
    }

    public function test_create_intra_state_proforma_with_mixed_gst_discount_roundoff_and_unique_numbering(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('proforma-invoices.store'), [
                'customer_id' => $this->intraCustomer->id,
                'invoice_date' => '2026-12-02',
                'valid_until' => '2026-12-16',
                'tax_type' => 'intra',
                'price_type' => 'exclusive',
                'status' => 'issued',
                'place_of_supply_state' => 'Maharashtra',
                'billing_address' => 'FC Road, Pune',
                'shipping_address' => 'Warehouse 2, Pune',
                'terms_and_conditions' => 'Valid for 14 days.',
                'notes' => 'Urgent quote',
                'items' => [
                    [
                        'product_id' => $this->product5->id,
                        'hsn_code' => '8544',
                        'batch_no' => 'B-001',
                        'uom_id' => $this->uom->id,
                        'quantity' => 2,
                        'unit_price' => 100.50,
                        'discount_type' => 'percent',
                        'discount_value' => 10,
                        'tax_rate' => 5,
                    ],
                    [
                        'product_id' => $this->product18->id,
                        'hsn_code' => '8517',
                        'batch_no' => 'B-002',
                        'uom_id' => $this->uom->id,
                        'quantity' => 1,
                        'unit_price' => 1000,
                        'discount_type' => 'amount',
                        'discount_value' => 100,
                        'tax_rate' => 18,
                    ],
                ],
            ]);

        $proforma1 = ProformaInvoice::first();
        $this->assertNotNull($proforma1);
        $response->assertRedirect(route('proforma-invoices.show', $proforma1));

        // Line 1: gross 201.00, 10% disc = 20.10, taxable = 180.90, 5% GST = 9.04 (cgst 4.52 + sgst 4.52)
        // Line 2: gross 1000.00, flat disc = 100.00, taxable = 900.00, 18% GST = 162.00 (cgst 81.00 + sgst 81.00)
        // Total taxable = 1080.90, CGST = 85.52, SGST = 85.52, IGST = 0, net = 1251.94 -> round_off = +0.06, grand_total = 1252.00
        $this->assertEquals('1080.90', $proforma1->taxable_amount);
        $this->assertEquals('120.10', $proforma1->discount_amount);
        $this->assertEquals('85.52', $proforma1->cgst_amount);
        $this->assertEquals('85.52', $proforma1->sgst_amount);
        $this->assertEquals('0.00', $proforma1->igst_amount);
        $this->assertEquals('0.06', $proforma1->round_off);
        $this->assertEquals('1252.00', $proforma1->grand_total);
        $this->assertStringContainsString('Rupees', $proforma1->amountInWords());

        // Create second proforma to verify unique sequential numbering
        $this->actingAs($this->adminUser)
            ->post(route('proforma-invoices.store'), [
                'customer_id' => $this->intraCustomer->id,
                'invoice_date' => '2026-12-02',
                'items' => [
                    [
                        'product_id' => $this->product5->id,
                        'quantity' => 1,
                        'unit_price' => 100,
                        'tax_rate' => 5,
                    ],
                ],
            ])->assertRedirect();

        $proforma2 = ProformaInvoice::orderByDesc('id')->first();
        $this->assertNotEquals($proforma1->proforma_no, $proforma2->proforma_no);

        // Verify zero impact on Tax Invoices and Stock Movements
        $this->assertEquals(0, Invoice::count());
        $this->assertEquals(0, StockMovement::count());
    }

    public function test_inter_state_proforma_calculates_igst(): void
    {
        $this->actingAs($this->adminUser)
            ->post(route('proforma-invoices.store'), [
                'customer_id' => $this->interCustomer->id,
                'invoice_date' => '2026-12-02',
                'tax_type' => 'inter',
                'place_of_supply_state' => 'Delhi',
                'items' => [
                    [
                        'product_id' => $this->product18->id,
                        'quantity' => 2,
                        'unit_price' => 1000,
                        'tax_rate' => 18,
                    ],
                ],
            ])->assertRedirect();

        $proforma = ProformaInvoice::first();
        $this->assertEquals('0.00', $proforma->cgst_amount);
        $this->assertEquals('0.00', $proforma->sgst_amount);
        $this->assertEquals('360.00', $proforma->igst_amount);
        $this->assertEquals('2360.00', $proforma->grand_total);
    }

    public function test_view_edit_print_preview_and_pdf_download(): void
    {
        $this->actingAs($this->adminUser)
            ->post(route('proforma-invoices.store'), [
                'customer_id' => $this->intraCustomer->id,
                'invoice_date' => '2026-12-02',
                'items' => [
                    [
                        'product_id' => $this->product18->id,
                        'hsn_code' => '8517',
                        'batch_no' => 'B-99',
                        'uom_id' => $this->uom->id,
                        'quantity' => 1,
                        'unit_price' => 1000,
                        'tax_rate' => 18,
                    ],
                ],
            ])->assertRedirect();

        $proforma = ProformaInvoice::first();

        // View
        $this->actingAs($this->adminUser)
            ->get(route('proforma-invoices.show', $proforma))
            ->assertStatus(200)
            ->assertSee($proforma->proforma_no)
            ->assertSee('Print Proforma Invoice')
            ->assertSee('Download PDF');

        // Edit & Update
        $this->actingAs($this->adminUser)
            ->get(route('proforma-invoices.edit', $proforma))
            ->assertStatus(200)
            ->assertSee($proforma->proforma_no);

        $this->actingAs($this->adminUser)
            ->put(route('proforma-invoices.update', $proforma), [
                'customer_id' => $this->intraCustomer->id,
                'invoice_date' => '2026-12-03',
                'status' => 'issued',
                'notes' => 'Updated remarks',
                'items' => [
                    [
                        'product_id' => $this->product18->id,
                        'hsn_code' => '8517',
                        'batch_no' => 'B-99',
                        'uom_id' => $this->uom->id,
                        'quantity' => 2,
                        'unit_price' => 1000,
                        'tax_rate' => 18,
                    ],
                ],
            ])->assertRedirect(route('proforma-invoices.show', $proforma));

        $proforma->refresh();
        $this->assertEquals('2360.00', $proforma->grand_total);
        $this->assertEquals('issued', $proforma->status);

        // Print Preview
        $this->actingAs($this->adminUser)
            ->get(route('proforma-invoices.preview', $proforma))
            ->assertStatus(200)
            ->assertSee('PROFORMA INVOICE')
            ->assertSee($proforma->proforma_no)
            ->assertSee($this->company->gstin)
            ->assertSee($this->intraCustomer->name);

        // PDF Download
        $pdfResponse = $this->actingAs($this->adminUser)
            ->get(route('proforma-invoices.pdf', $proforma));
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }

    public function test_convert_to_tax_invoice_carries_forward_data_and_prevents_duplicates(): void
    {
        $this->actingAs($this->adminUser)
            ->post(route('proforma-invoices.store'), [
                'customer_id' => $this->intraCustomer->id,
                'invoice_date' => '2026-12-02',
                'status' => 'issued',
                'items' => [
                    [
                        'product_id' => $this->product18->id,
                        'hsn_code' => '8517',
                        'batch_no' => 'B-77',
                        'uom_id' => $this->uom->id,
                        'quantity' => 3,
                        'unit_price' => 1000,
                        'tax_rate' => 18,
                    ],
                ],
            ])->assertRedirect();

        $proforma = ProformaInvoice::first();

        $convertResponse = $this->actingAs($this->adminUser)
            ->post(route('proforma-invoices.convert', $proforma));

        $this->assertEquals(1, Invoice::count());
        $invoice = Invoice::with('items')->first();
        $convertResponse->assertRedirect(route('invoices.show', $invoice));

        $this->assertEquals($proforma->customer_id, $invoice->customer_id);
        $this->assertEquals($proforma->grand_total, $invoice->grand_total);
        $this->assertEquals($proforma->proforma_no, $invoice->reference_no);
        $this->assertCount(1, $invoice->items);
        $this->assertEquals('B-77', $invoice->items->first()->batch_no);

        $proforma->refresh();
        $this->assertEquals('converted', $proforma->status);
        $this->assertEquals($invoice->id, $proforma->converted_invoice_id);

        // Attempt duplicate conversion -> blocked with validation error, still only 1 Invoice
        $dupResponse = $this->actingAs($this->adminUser)
            ->post(route('proforma-invoices.convert', $proforma));
        $dupResponse->assertSessionHasErrors('status');
        $this->assertEquals(1, Invoice::count());
    }
}
