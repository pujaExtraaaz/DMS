<?php

namespace Tests\Feature\Sales;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TaxInvoiceListingAmountTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;
    protected Customer $customer;
    protected Product $product;
    protected Uom $uom;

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

        $branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MB-01',
            'company_id' => $this->company->id,
            'is_active' => true,
        ]);

        Warehouse::create([
            'name' => 'Central Warehouse',
            'code' => 'CW-01',
            'company_id' => $this->company->id,
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);

        $ctype = CustomerType::firstOrCreate(['code' => 'CUST'], ['name' => 'Customer', 'is_active' => true]);

        $this->customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $ctype->id,
            'name' => 'Reference Client Pvt Ltd',
            'code' => 'CUST-01',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'state' => 'Maharashtra',
            'is_active' => true,
        ]);

        $this->uom = Uom::firstOrCreate(['code' => 'PCS'], ['name' => 'Pieces', 'is_active' => true]);

        $this->product = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Audio Conferencing System',
            'sku' => 'ACS-01',
            'serial_no' => 'SN-ACS-01',
            'base_uom_id' => $this->uom->id,
            'selling_price' => 9322.00,
            'purchase_price' => 7000.00,
            'mrp' => 11000.00,
            'tax_rate' => 18.00,
            'is_active' => true,
        ]);
    }

    public function test_tax_invoice_listing_matches_details_preview_pdf_and_exports_for_reference_and_all_tax_cases(): void
    {
        // Reference Invoice AVIT26-270008: Subtotal 9,322.00 + CGST 838.98 + SGST 838.98 = Grand Total 10,999.96 (Paid 10,999.96)
        $refInvoice = Invoice::create([
            'company_id' => $this->company->id,
            'invoice_no' => 'AVIT26-270008',
            'customer_id' => $this->customer->id,
            'salesperson_id' => $this->user->id,
            'invoice_date' => '2026-11-30',
            'price_type' => 'exclusive',
            'tax_type' => 'intra',
            'status' => 'paid',
            'subtotal' => 9322.00,
            'taxable_amount' => 9322.00,
            'discount_amount' => 0.00,
            'tax_amount' => 1677.96,
            'cgst_amount' => 838.98,
            'sgst_amount' => 838.98,
            'igst_amount' => 0.00,
            'round_off' => 0.00,
            'grand_total' => 10999.96,
            'paid_amount' => 10999.96,
        ]);

        InvoiceItem::create([
            'invoice_id' => $refInvoice->id,
            'product_id' => $this->product->id,
            'uom_id' => $this->uom->id,
            'quantity' => 1,
            'unit_price' => 9322.00,
            'entered_unit_price' => 9322.00,
            'taxable_amount' => 9322.00,
            'tax_rate' => 18.00,
            'tax_amount' => 1677.96,
            'cgst_amount' => 838.98,
            'sgst_amount' => 838.98,
            'igst_amount' => 0.00,
            'line_total' => 10999.96,
        ]);

        // Tax Inclusive + IGST + Discount + Round-off + Partial Payment
        $igstInvoice = Invoice::create([
            'company_id' => $this->company->id,
            'invoice_no' => 'AVIT26-270009',
            'customer_id' => $this->customer->id,
            'salesperson_id' => $this->user->id,
            'invoice_date' => '2026-11-30',
            'price_type' => 'inclusive',
            'tax_type' => 'inter',
            'status' => 'partial',
            'subtotal' => 10000.00,
            'taxable_amount' => 10000.00,
            'discount_amount' => 500.00,
            'tax_amount' => 1800.00,
            'cgst_amount' => 0.00,
            'sgst_amount' => 0.00,
            'igst_amount' => 1800.00,
            'round_off' => 0.04,
            'grand_total' => 11800.04,
            'paid_amount' => 5000.00,
        ]);

        // 1. Listing page displays Grand Total ₹10,999.96 (NOT taxable subtotal ₹9,322.00) and ₹11,800.04 (NOT ₹5,000.00 paid)
        $indexRes = $this->actingAs($this->user)->get(route('invoices.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('AVIT26-270008');
        $indexRes->assertSee('10,999.96');
        $indexRes->assertDontSee('₹9,322.00');
        $indexRes->assertSee('AVIT26-270009');
        $indexRes->assertSee('11,800.04');

        // 2. Invoice Details page displays Grand Total ₹10,999.96
        $showRes = $this->actingAs($this->user)->get(route('invoices.show', $refInvoice));
        $showRes->assertOk()->assertSee('10,999.96');

        // 3. Invoice Preview page displays Grand Total ₹10,999.96
        $previewRes = $this->actingAs($this->user)->get(route('invoices.preview', $refInvoice));
        $previewRes->assertOk()->assertSee('10,999.96');

        // 4. Single Invoice PDF export returns 200 application/pdf
        $pdfRes = $this->actingAs($this->user)->get(route('invoices.export', ['invoice' => $refInvoice, 'format' => 'pdf']));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // 5. Single Invoice CSV & Excel exports contain 10,999.96
        $csvRes = $this->actingAs($this->user)->get(route('invoices.export', ['invoice' => $refInvoice, 'format' => 'csv']));
        $csvRes->assertOk();
        $this->assertStringContainsString('10,999.96', $csvRes->streamedContent());

        // 6. Listing Excel export contains 10999.96 and 11800.04
        $listXlsxRes = $this->actingAs($this->user)->get(route('invoices.index', ['export' => 'xlsx']));
        $listXlsxRes->assertOk();
        $tmpFile = tempnam(sys_get_temp_dir(), 'inv_list_');
        file_put_contents($tmpFile, $listXlsxRes->streamedContent());
        $spreadsheet = IOFactory::load($tmpFile);
        $sheetText = json_encode($spreadsheet->getSheet(0)->toArray(), JSON_UNESCAPED_UNICODE);
        @unlink($tmpFile);
        $this->assertStringContainsString('10999.96', (string) $sheetText);
        $this->assertStringContainsString('11800.04', (string) $sheetText);
    }
}
