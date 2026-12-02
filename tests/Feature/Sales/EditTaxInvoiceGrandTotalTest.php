<?php

namespace Tests\Feature\Sales;

use App\Domains\Inventory\Services\StockMovementService;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Sales\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EditTaxInvoiceGrandTotalTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;
    protected Customer $customer;
    protected Customer $igstCustomer;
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
            'state' => 'Maharashtra',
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

        $this->warehouse = Warehouse::create([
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
            'name' => 'Intra State Client',
            'code' => 'CUST-INTRA',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'state' => 'Maharashtra',
            'is_active' => true,
        ]);

        $this->igstCustomer = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $ctype->id,
            'name' => 'Inter State Client',
            'code' => 'CUST-INTER',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'state' => 'Karnataka',
            'is_active' => true,
        ]);

        $this->uom = Uom::firstOrCreate(['code' => 'PCS'], ['name' => 'Pieces', 'is_active' => true]);

        $this->product = Product::create([
            'company_id' => $this->company->id,
            'name' => 'CAT6 Patch Cord',
            'sku' => 'CAT6-PC',
            'serial_no' => 'SN-CAT6-PC',
            'base_uom_id' => $this->uom->id,
            'selling_price' => 126.27,
            'purchase_price' => 80.00,
            'mrp' => 160.00,
            'tax_rate' => 18.00,
            'is_active' => true,
        ]);

        app(StockMovementService::class)->recordIn(
            product: $this->product,
            uom: $this->uom,
            quantity: 5000,
            type: 'opening',
            notes: 'Test stock',
            user: $this->user,
            warehouseId: $this->warehouse->id,
            unitCost: 80,
        );
    }

    public function test_reference_invoice_loads_and_saves_exact_grand_total_without_changes_and_updates_when_edited(): void
    {
        // Create Reference Invoice: Qty 1001 * 126.27 @ 18% GST (CGST 9% + SGST 9%) + Round off 0.40 = 1,49,148.00
        $createRes = $this->actingAs($this->user)->post(route('invoices.store'), [
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'invoice_date' => '2026-11-30',
            'price_type' => 'exclusive',
            'delivery_state' => 'Maharashtra',
            'round_off' => '0.40',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'uom_id' => $this->uom->id,
                    'quantity' => 1001,
                    'unit_price' => 126.27,
                    'discount_type' => 'flat',
                    'discount_value' => 0,
                    'tax_rate' => 18,
                ],
            ],
        ]);
        $createRes->assertRedirect();

        $invoice = Invoice::latest('id')->firstOrFail();
        $this->assertEquals(126396.27, (float) $invoice->subtotal);
        $this->assertEquals(22751.33, (float) $invoice->tax_amount);
        $this->assertEquals(22751.33, round((float) $invoice->cgst_amount + (float) $invoice->sgst_amount, 2));
        $this->assertEquals(0.40, (float) $invoice->round_off);
        $this->assertEquals(149148.00, (float) $invoice->grand_total);

        // Open Edit page: preserves saved roundOff and isManualRoundOff = true
        $editRes = $this->actingAs($this->user)->get(route('invoices.edit', $invoice));
        $editRes->assertOk();
        $editRes->assertSee('roundOff: 0.4', false);
        $editRes->assertSee('isManualRoundOff: true', false);
        $editRes->assertSee('126.27');

        // Save without changes -> financial values remain identical
        $this->actingAs($this->user)->put(route('invoices.update', $invoice), [
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'invoice_date' => '2026-11-30',
            'price_type' => 'exclusive',
            'delivery_state' => 'Maharashtra',
            'round_off' => '0.40',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'uom_id' => $this->uom->id,
                    'quantity' => 1001,
                    'unit_price' => 126.27,
                    'discount_type' => 'flat',
                    'discount_value' => 0,
                    'tax_rate' => 18,
                ],
            ],
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(149148.00, (float) $invoice->grand_total);

        // Cross-module consistency: Index, Show, Preview all show 1,49,148.00 / 149,148.00
        $this->actingAs($this->user)->get(route('invoices.show', $invoice))->assertOk()->assertSee('149,148.00');
        $this->actingAs($this->user)->get(route('invoices.preview', $invoice))->assertOk()->assertSee('149,148.00');
        $this->actingAs($this->user)->get(route('invoices.index'))->assertOk()->assertSee('149,148.00');

        // Change quantity + per-item discount + invoice-level discount -> recalculates accurately
        $this->actingAs($this->user)->put(route('invoices.update', $invoice), [
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'invoice_date' => '2026-11-30',
            'price_type' => 'exclusive',
            'delivery_state' => 'Maharashtra',
            'universal_discount_type' => 'flat',
            'universal_discount_value' => 100,
            'round_off' => '0.00',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'uom_id' => $this->uom->id,
                    'quantity' => 10,
                    'unit_price' => 200.00,
                    'discount_type' => 'percent',
                    'discount_value' => 10, // 2000 - 200 = 1800
                    'tax_rate' => 18,
                ],
            ],
        ])->assertRedirect();

        $invoice->refresh();
        // Line taxable = 1800, universal flat discount = 100 -> Net taxable = 1700, Tax = 324.00, Grand total = 2024.00
        $this->assertEquals(1700.00, (float) $invoice->taxable_amount);
        $this->assertEquals(324.00, (float) $invoice->tax_amount);
        $this->assertEquals(2024.00, (float) $invoice->grand_total);
    }

    public function test_tax_inclusive_invoice_edit_loads_entered_unit_price_and_preserves_grand_total(): void
    {
        // Create Tax Inclusive invoice: Qty 10 * ₹118.00 (inclusive of 18% GST) = ₹1,180.00
        $this->actingAs($this->user)->post(route('invoices.store'), [
            'customer_id' => $this->igstCustomer->id,
            'warehouse_id' => $this->warehouse->id,
            'invoice_date' => '2026-11-30',
            'price_type' => 'inclusive',
            'delivery_state' => 'Karnataka',
            'round_off' => '0.00',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'uom_id' => $this->uom->id,
                    'quantity' => 10,
                    'unit_price' => 118.00,
                    'discount_type' => 'flat',
                    'discount_value' => 0,
                    'tax_rate' => 18,
                ],
            ],
        ])->assertRedirect();

        $invoice = Invoice::latest('id')->firstOrFail();
        $this->assertEquals(1000.00, (float) $invoice->taxable_amount);
        $this->assertEquals(180.00, (float) $invoice->igst_amount);
        $this->assertEquals(1180.00, (float) $invoice->grand_total);

        // Edit page MUST load entered_unit_price (118) and NOT double-strip GST from unit_price (100)
        $editRes = $this->actingAs($this->user)->get(route('invoices.edit', $invoice));
        $editRes->assertOk();
        $editRes->assertSee('118');
    }
}
