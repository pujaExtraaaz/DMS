<?php

namespace Tests\Feature\Organization;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanyDigitalSignatureTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        Permission::firstOrCreate(['name' => 'organization.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'organization.edit', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'invoices.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'sales.view', 'guard_name' => 'web']);

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

        $this->company = Company::create([
            'name' => 'Acme Corporation',
            'code' => 'ACM001',
            'state' => 'Maharashtra',
            'gstin' => '27AAACA9999F1Z9',
            'is_active' => true,
        ]);

        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
        ]);
        $this->user->assignRole($role);
    }

    public function test_company_profile_shows_digital_signature_fields(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('organization.company-profile'));

        $response->assertOk();
        $response->assertSee('Digital Signature &amp; Stamp', false);
        $response->assertSee('Auto-print company signature');
    }

    public function test_can_upload_signature_stamp_and_enable_print_toggle(): void
    {
        $signature = UploadedFile::fake()->image('sign.png', 200, 80);
        $stamp = UploadedFile::fake()->image('stamp.png', 120, 120);

        $response = $this->actingAs($this->user)
            ->put(route('organization.company-profile.update'), [
                'name' => 'Acme Corporation',
                'digital_signature' => $signature,
                'company_stamp' => $stamp,
                'print_signature_on_invoices' => '1',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('organization.company-profile'));

        $this->company->refresh();
        $this->assertNotNull($this->company->digital_signature_path);
        $this->assertNotNull($this->company->company_stamp_path);
        $this->assertTrue($this->company->print_signature_on_invoices);
        $this->assertTrue($this->company->shouldPrintSignatureOnInvoices());
        Storage::disk('public')->assertExists($this->company->digital_signature_path);
        Storage::disk('public')->assertExists($this->company->company_stamp_path);
    }

    public function test_can_remove_signature_and_disable_print_toggle(): void
    {
        Storage::disk('public')->put('companies/signatures/old.png', 'sig');
        Storage::disk('public')->put('companies/stamps/old.png', 'stamp');

        $this->company->update([
            'digital_signature_path' => 'companies/signatures/old.png',
            'company_stamp_path' => 'companies/stamps/old.png',
            'print_signature_on_invoices' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('organization.company-profile.update'), [
                'name' => 'Acme Corporation',
                'remove_digital_signature' => '1',
                'remove_company_stamp' => '1',
                'print_signature_on_invoices' => '0',
            ]);

        $response->assertSessionHasNoErrors();
        $this->company->refresh();
        $this->assertNull($this->company->digital_signature_path);
        $this->assertNull($this->company->company_stamp_path);
        $this->assertFalse($this->company->print_signature_on_invoices);
        $this->assertFalse($this->company->shouldPrintSignatureOnInvoices());
        Storage::disk('public')->assertMissing('companies/signatures/old.png');
        Storage::disk('public')->assertMissing('companies/stamps/old.png');
    }

    public function test_invoice_preview_prints_signature_when_enabled(): void
    {
        Storage::disk('public')->put('companies/signatures/sign.png', 'sig');
        Storage::disk('public')->put('companies/stamps/stamp.png', 'stamp');

        $this->company->update([
            'digital_signature_path' => 'companies/signatures/sign.png',
            'company_stamp_path' => 'companies/stamps/stamp.png',
            'print_signature_on_invoices' => true,
        ]);

        $invoice = $this->makeInvoice();

        $response = $this->actingAs($this->user)
            ->get(route('invoices.preview', $invoice));

        $response->assertOk();
        $response->assertSee('alt="Authorized signature"', false);
        $response->assertSee('alt="Company stamp"', false);
        $response->assertSee('Authorized Signatory');
    }

    public function test_invoice_preview_hides_signature_when_disabled(): void
    {
        Storage::disk('public')->put('companies/signatures/sign.png', 'sig');

        $this->company->update([
            'digital_signature_path' => 'companies/signatures/sign.png',
            'print_signature_on_invoices' => false,
        ]);

        $invoice = $this->makeInvoice();

        $response = $this->actingAs($this->user)
            ->get(route('invoices.preview', $invoice));

        $response->assertOk();
        $response->assertDontSee('alt="Authorized signature"', false);
        $response->assertSee('Authorized Signatory');
    }

    private function makeInvoice(): Invoice
    {
        $branch = Branch::create([
            'company_id' => $this->company->id,
            'name' => 'HQ',
            'code' => 'HQ',
            'is_active' => true,
        ]);

        FinancialYear::create([
            'company_id' => $this->company->id,
            'name' => 'FY 2026-2027',
            'starts_on' => Carbon::now()->subMonths(2)->startOfMonth()->toDateString(),
            'ends_on' => Carbon::now()->addMonths(10)->endOfMonth()->toDateString(),
            'is_active' => true,
        ]);

        Warehouse::create([
            'company_id' => $this->company->id,
            'branch_id' => $branch->id,
            'name' => 'Main',
            'code' => 'WH-01',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'name' => 'Buyer Co',
            'code' => 'BUYER-01',
            'gstin' => '27AABCZ5555K1Z2',
            'state' => 'Maharashtra',
            'party_type' => 'customer',
            'is_active' => true,
        ]);

        $uom = Uom::create([
            'company_id' => $this->company->id,
            'name' => 'Nos',
            'code' => 'NOS',
        ]);

        $product = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Widget',
            'code' => 'WID-01',
            'sku' => 'WID-01',
            'serial_no' => 'WID-01',
            'type' => 'goods',
            'base_uom_id' => $uom->id,
            'uom_id' => $uom->id,
            'hsn_sac' => '8471',
            'hsn_code' => '8471',
            'tax_rate' => 18.00,
            'purchase_price' => 800.00,
            'selling_price' => 1000.00,
            'tracking_type' => 'none',
            'is_active' => true,
        ]);

        $invoice = Invoice::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-SIG-001',
            'invoice_date' => Carbon::now()->toDateString(),
            'tax_type' => 'intra',
            'subtotal' => 1000,
            'taxable_amount' => 1000,
            'cgst_amount' => 90,
            'sgst_amount' => 90,
            'igst_amount' => 0,
            'tax_amount' => 180,
            'discount_amount' => 0,
            'round_off' => 0,
            'grand_total' => 1180,
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'qr_token' => bin2hex(random_bytes(16)),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'uom_id' => $uom->id,
            'quantity' => 1,
            'unit_price' => 1000,
            'entered_unit_price' => 1000,
            'selling_price' => 1000,
            'taxable_amount' => 1000,
            'hsn_code' => '8471',
            'tax_rate' => 18.00,
            'gst_rate' => 18.00,
            'cgst_rate' => 9.00,
            'cgst_amount' => 90,
            'sgst_rate' => 9.00,
            'sgst_amount' => 90,
            'igst_rate' => 0,
            'igst_amount' => 0,
            'discount_amount' => 0,
            'tax_amount' => 180,
            'line_total' => 1180,
            'total_amount' => 1180,
        ]);

        return $invoice;
    }
}
