<?php

namespace Tests\Feature\Sales;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Company;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WarrantyStatusLookupTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['warranty_status.view', 'warranty_status.search', 'warranty_status.manage', 'sales.view', 'invoices.view'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->company = Company::create([
            'name' => 'Warranty Co',
            'legal_name' => 'Warranty Co Ltd',
            'code' => 'WRN',
            'is_active' => true,
        ]);

        $role = Role::firstOrCreate(['name' => 'warranty-tester', 'guard_name' => 'web']);
        $role->syncPermissions(['warranty_status.view', 'warranty_status.search', 'sales.view', 'invoices.view']);

        $this->user = User::factory()->create(['company_id' => $this->company->id]);
        $this->user->assignRole($role);
    }

    public function test_invoice_not_found_message(): void
    {
        $this->actingAs($this->user)
            ->get(route('sales.warranty-status.index', ['invoice_no' => 'MISSING-999']))
            ->assertOk()
            ->assertSee('No invoice found for this invoice number.');
    }

    public function test_shows_warranty_for_invoice_items(): void
    {
        $customer = Customer::create([
            'company_id' => $this->company->id,
            'name' => 'Warranty Customer',
            'code' => 'WC-01',
            'phone' => '9988776655',
            'is_active' => true,
        ]);

        $uom = Uom::create(['name' => 'Nos', 'code' => 'NOS', 'is_active' => true]);

        $product = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Camera X',
            'sku' => 'CAM-X',
            'serial_no' => 'SN-CAM-X',
            'warranty' => '12 months',
            'base_uom_id' => $uom->id,
            'is_active' => true,
        ]);

        $invoice = Invoice::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-WRN-001',
            'invoice_date' => now()->subMonths(2)->toDateString(),
            'price_type' => 'exclusive',
            'tax_type' => 'intra',
            'status' => 'posted',
            'subtotal' => 1000,
            'taxable_amount' => 1000,
            'grand_total' => 1000,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'uom_id' => $uom->id,
            'quantity' => 1,
            'unit_price' => 1000,
            'entered_unit_price' => 1000,
            'taxable_amount' => 1000,
            'line_total' => 1000,
        ]);

        $this->actingAs($this->user)
            ->get(route('sales.warranty-status.index', ['invoice_no' => 'INV-WRN-001']))
            ->assertOk()
            ->assertSee('INV-WRN-001')
            ->assertSee('Warranty Customer')
            ->assertSee('Camera X')
            ->assertSee('Under Warranty');
    }
}
