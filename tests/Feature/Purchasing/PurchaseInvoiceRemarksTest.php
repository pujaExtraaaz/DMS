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
use App\Domains\Purchasing\Models\PurchaseInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchaseInvoiceRemarksTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;
    protected Customer $supplier;
    protected Warehouse $warehouse;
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
            'starts_on' => now()->subMonths(6)->toDateString(),
            'ends_on' => now()->addMonths(6)->toDateString(),
            'is_current' => true,
            'is_closed' => false,
        ]);

        $branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MB-01',
            'company_id' => $this->company->id,
            'is_active' => true,
        ]);

        $this->warehouse = Warehouse::create([
            'name' => 'Central Warehouse',
            'code' => 'CW-01',
            'company_id' => $this->company->id,
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);

        $ctype = CustomerType::firstOrCreate(
            ['code' => 'VENDOR'],
            ['name' => 'Vendor', 'is_active' => true]
        );

        $this->supplier = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $ctype->id,
            'name' => 'Apex Electronics Pvt Ltd',
            'code' => 'SUP-01',
            'email' => 'apex@example.com',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'is_active' => true,
        ]);

        $this->uom = Uom::firstOrCreate(
            ['code' => 'PCS'],
            ['name' => 'Pieces', 'is_active' => true]
        );

        $this->product = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Network Switch 24-Port',
            'sku' => 'NET-SW-24',
            'serial_no' => 'SN-NET-SW-24',
            'base_uom_id' => $this->uom->id,
            'purchase_price' => 4500.00,
            'selling_price' => 5500.00,
            'mrp' => 6000.00,
            'tax_rate' => 18.00,
            'is_active' => true,
        ]);
    }

    public function test_create_form_renders_remarks_textarea_and_persists_on_save_as_draft_and_open(): void
    {
        $createRes = $this->actingAs($this->user)->get(route('purchasing.invoices.create'));
        $createRes->assertOk();
        $createRes->assertSee('name="notes"', false);
        $createRes->assertSee('Enter purchase invoice remarks...');

        // Save as Draft
        $draftRemarks = "Draft remark line 1\nVerify serials on delivery.";
        $draftRes = $this->actingAs($this->user)->post(route('purchasing.invoices.store'), [
            'save_mode' => 'draft',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'invoice_date' => now()->toDateString(),
            'supplier_invoice_number' => 'SUP-DRAFT-01',
            'notes' => $draftRemarks,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'uom_id' => $this->uom->id,
                    'quantity' => 2,
                    'unit_cost' => 4500,
                    'tax_percent' => 18,
                ],
            ],
        ]);
        $draftRes->assertRedirect();

        $draftInvoice = PurchaseInvoice::where('supplier_invoice_no', 'SUP-DRAFT-01')->first();
        $this->assertNotNull($draftInvoice);
        $this->assertSame($draftRemarks, $draftInvoice->notes);

        // Save as Open
        $openRemarks = "Open invoice remark:\nKeep material in transit bay B.";
        $openRes = $this->actingAs($this->user)->post(route('purchasing.invoices.store'), [
            'save_mode' => 'open',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'invoice_date' => now()->toDateString(),
            'supplier_invoice_number' => 'SUP-OPEN-01',
            'notes' => $openRemarks,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'uom_id' => $this->uom->id,
                    'quantity' => 3,
                    'unit_cost' => 4500,
                    'tax_percent' => 18,
                ],
            ],
        ]);
        $openRes->assertRedirect();

        $openInvoice = PurchaseInvoice::where('supplier_invoice_no', 'SUP-OPEN-01')->first();
        $this->assertNotNull($openInvoice);
        $this->assertSame($openRemarks, $openInvoice->notes);
    }

    public function test_edit_prefills_remarks_and_updates_without_overwriting_other_fields(): void
    {
        $initialRemarks = 'Initial special packing instruction';
        $this->actingAs($this->user)->post(route('purchasing.invoices.store'), [
            'save_mode' => 'open',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'invoice_date' => now()->toDateString(),
            'supplier_invoice_number' => 'SUP-EDIT-01',
            'notes' => $initialRemarks,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'uom_id' => $this->uom->id,
                    'quantity' => 2,
                    'unit_cost' => 4500,
                    'tax_percent' => 18,
                ],
            ],
        ]);

        $invoice = PurchaseInvoice::where('supplier_invoice_no', 'SUP-EDIT-01')->firstOrFail();
        $originalGrandTotal = (float) $invoice->grand_total;

        // Edit page prefills remarks
        $editRes = $this->actingAs($this->user)->get(route('purchasing.invoices.edit', $invoice));
        $editRes->assertOk();
        $editRes->assertSee('name="notes"', false);
        $editRes->assertSee($initialRemarks);

        // Update remarks
        $updatedRemarks = "Updated remark:\nChecked and approved by QA.";
        $updateRes = $this->actingAs($this->user)->put(route('purchasing.invoices.update', $invoice), [
            'save_mode' => 'open',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'invoice_date' => $invoice->invoice_date->toDateString(),
            'supplier_invoice_number' => 'SUP-EDIT-01',
            'notes' => $updatedRemarks,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'uom_id' => $this->uom->id,
                    'quantity' => 2,
                    'unit_cost' => 4500,
                    'tax_percent' => 18,
                ],
            ],
        ]);
        $updateRes->assertRedirect();

        $invoice->refresh();
        $this->assertSame($updatedRemarks, $invoice->notes);
        $this->assertSame($originalGrandTotal, (float) $invoice->grand_total);
        $this->assertSame('SUP-EDIT-01', $invoice->supplier_invoice_no);
    }

    public function test_remarks_appear_on_show_preview_pdf_excel_and_csv_exports(): void
    {
        $remarksText = 'Urgent warranty batch — verify serial sticker on outer box.';
        $this->actingAs($this->user)->post(route('purchasing.invoices.store'), [
            'save_mode' => 'open',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'invoice_date' => now()->toDateString(),
            'supplier_invoice_number' => 'SUP-EXP-01',
            'notes' => $remarksText,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'uom_id' => $this->uom->id,
                    'quantity' => 1,
                    'unit_cost' => 4500,
                    'tax_percent' => 18,
                ],
            ],
        ]);

        $invoice = PurchaseInvoice::where('supplier_invoice_no', 'SUP-EXP-01')->firstOrFail();

        // 1. Show view
        $showRes = $this->actingAs($this->user)->get(route('purchasing.invoices.show', $invoice));
        $showRes->assertOk();
        $showRes->assertSee('Remarks');
        $showRes->assertSee($remarksText);

        // 2. Print / Preview view
        $previewRes = $this->actingAs($this->user)->get(route('purchasing.invoices.preview', $invoice));
        $previewRes->assertOk();
        $previewRes->assertSee($remarksText);

        // 3. Single PDF export
        $pdfRes = $this->actingAs($this->user)->get(route('purchasing.invoices.export', ['invoice' => $invoice, 'format' => 'pdf']));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // 4. Single CSV export contains full remarks
        $csvRes = $this->actingAs($this->user)->get(route('purchasing.invoices.export', ['invoice' => $invoice, 'format' => 'csv']));
        $csvRes->assertOk();
        $this->assertStringContainsString($remarksText, $csvRes->streamedContent());

        // 5. Single Excel export contains full remarks
        $xlsxRes = $this->actingAs($this->user)->get(route('purchasing.invoices.export', ['invoice' => $invoice, 'format' => 'excel']));
        $xlsxRes->assertOk();
        $tmpFile = tempnam(sys_get_temp_dir(), 'pi_xlsx_');
        file_put_contents($tmpFile, $xlsxRes->streamedContent());
        $spreadsheet = IOFactory::load($tmpFile);
        $sheetText = json_encode($spreadsheet->getActiveSheet()->toArray(), JSON_UNESCAPED_UNICODE);
        @unlink($tmpFile);
        $this->assertStringContainsString($remarksText, (string) $sheetText);

        // 6. Listing Excel export contains full remarks
        $listXlsxRes = $this->actingAs($this->user)->get(route('purchasing.invoices.index', ['export' => 'excel']));
        $listXlsxRes->assertOk();
        $tmpListFile = tempnam(sys_get_temp_dir(), 'pi_list_xlsx_');
        file_put_contents($tmpListFile, $listXlsxRes->streamedContent());
        $listSpreadsheet = IOFactory::load($tmpListFile);
        $listText = json_encode($listSpreadsheet->getSheet(0)->toArray(), JSON_UNESCAPED_UNICODE);
        @unlink($tmpListFile);
        $this->assertStringContainsString($remarksText, (string) $listText);
    }
}
