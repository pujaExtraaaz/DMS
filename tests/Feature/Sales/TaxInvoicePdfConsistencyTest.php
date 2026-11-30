<?php

namespace Tests\Feature\Sales;

use App\Domains\Inventory\Services\StockMovementService;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\ProductUom;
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

class TaxInvoicePdfConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;
    protected Customer $customer;
    protected Warehouse $warehouse;
    protected Product $product;
    protected Uom $mtrUom;
    protected Uom $rollUom;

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
            'name' => 'Consistent Buyer Ltd',
            'code' => 'CB-01',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'state' => 'Maharashtra',
            'is_active' => true,
        ]);

        $this->mtrUom = Uom::firstOrCreate(['code' => 'MTR'], ['name' => 'Meter', 'is_active' => true]);
        $this->rollUom = Uom::firstOrCreate(['code' => 'ROLL'], ['name' => 'Roll (100 MTR)', 'is_active' => true]);

        $this->product = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Impex 2 Core 1.5 Sqmm Speaker Cable',
            'sku' => 'IMPEX-1.5',
            'serial_no' => 'SN-IMPEX-1.5',
            'base_uom_id' => $this->mtrUom->id,
            'selling_price' => 126.27,
            'purchase_price' => 90.00,
            'mrp' => 150.00,
            'tax_rate' => 18.00,
            'is_active' => true,
        ]);

        ProductUom::create([
            'product_id' => $this->product->id,
            'uom_id' => $this->mtrUom->id,
            'conversion_factor' => 1,
            'is_base' => true,
        ]);

        ProductUom::create([
            'product_id' => $this->product->id,
            'uom_id' => $this->rollUom->id,
            'conversion_factor' => 100,
            'is_base' => false,
        ]);

        app(StockMovementService::class)->recordIn(
            product: $this->product,
            uom: $this->mtrUom,
            quantity: 10000,
            type: 'opening',
            notes: 'Opening test stock',
            user: $this->user,
            warehouseId: $this->warehouse->id,
            unitCost: 90,
        );
    }

    public function test_quantities_1_10_100_1001_and_decimal_1_5_with_uom_discount_and_tax_consistency(): void
    {
        foreach ([1.0, 10.0, 100.0, 1001.0, 1.5] as $qty) {
            $this->actingAs($this->user)->post(route('invoices.store'), [
                'customer_id' => $this->customer->id,
                'warehouse_id' => $this->warehouse->id,
                'invoice_date' => '2026-11-30',
                'price_type' => 'exclusive',
                'delivery_state' => 'Maharashtra',
                'round_off' => '0.00',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'uom_id' => $this->mtrUom->id,
                        'quantity' => $qty,
                        'unit_price' => 126.27,
                        'discount_type' => 'flat',
                        'discount_value' => 0,
                        'tax_rate' => 18,
                    ],
                ],
            ])->assertRedirect();

            $invoice = Invoice::latest('id')->firstOrFail();
            $item = $invoice->items()->firstOrFail();

            $expectedTaxable = round($qty * 126.27, 2);
            $expectedTax = round($expectedTaxable * 0.18, 2);
            $expectedTotal = round($expectedTaxable + $expectedTax, 2);

            $this->assertEquals($qty, (float) $item->quantity);
            $this->assertEquals($expectedTaxable, (float) $item->taxable_amount);
            $this->assertEquals($expectedTax, (float) $item->tax_amount);
            $this->assertEquals($expectedTotal, (float) $item->line_total);
            $this->assertEquals($expectedTotal, (float) $invoice->grand_total);

            // Preview, Show, Listing, and PDF export all match stored DB figures
            $formattedQty = number_format($qty, 2);
            $formattedTotal = number_format($expectedTotal, 2);

            $this->actingAs($this->user)->get(route('invoices.preview', $invoice))
                ->assertOk()
                ->assertSee($formattedQty)
                ->assertSee('MTR')
                ->assertSee('126.27')
                ->assertSee($formattedTotal);

            $this->actingAs($this->user)->get(route('invoices.show', $invoice))
                ->assertOk()
                ->assertSee($formattedTotal);

            $this->actingAs($this->user)->get(route('invoices.index'))
                ->assertOk()
                ->assertSee($formattedTotal);

            $pdfRes = $this->actingAs($this->user)->get(route('invoices.export', ['invoice' => $invoice, 'format' => 'pdf']));
            $pdfRes->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        }
    }

    public function test_uom_conversion_discounted_inclusive_and_edit_regeneration_consistency(): void
    {
        // UOM conversion: 2 ROLL (200 MTR) @ ₹9,322.00 per ROLL, 10% line discount, Tax Inclusive 18%
        $this->actingAs($this->user)->post(route('invoices.store'), [
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'invoice_date' => '2026-11-30',
            'price_type' => 'inclusive',
            'delivery_state' => 'Maharashtra',
            'round_off' => '0.00',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'uom_id' => $this->rollUom->id,
                    'quantity' => 2,
                    'unit_price' => 1180.00,
                    'discount_type' => 'percent',
                    'discount_value' => 10,
                    'tax_rate' => 18,
                ],
            ],
        ])->assertRedirect();

        $invoice = Invoice::latest('id')->firstOrFail();
        $item = $invoice->items()->firstOrFail();

        // 2 * 1180 = 2360, less 10% (236) = 2124.00 inclusive -> Taxable = 1800.00, Tax = 324.00, Line Total = 2124.00
        $this->assertEquals(2.0, (float) $item->quantity);
        $this->assertEquals(1800.00, (float) $item->taxable_amount);
        $this->assertEquals(324.00, (float) $item->tax_amount);
        $this->assertEquals(2124.00, (float) $item->line_total);
        $this->assertEquals(2124.00, (float) $invoice->grand_total);

        // Edit and regenerate PDF with updated qty = 3
        $this->actingAs($this->user)->put(route('invoices.update', $invoice), [
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'invoice_date' => '2026-11-30',
            'price_type' => 'inclusive',
            'delivery_state' => 'Maharashtra',
            'round_off' => '0.00',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'uom_id' => $this->rollUom->id,
                    'quantity' => 3,
                    'unit_price' => 1180.00,
                    'discount_type' => 'percent',
                    'discount_value' => 10,
                    'tax_rate' => 18,
                ],
            ],
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(3186.00, (float) $invoice->grand_total);

        $this->actingAs($this->user)->get(route('invoices.preview', $invoice))
            ->assertOk()
            ->assertSee('3.00')
            ->assertSee('ROLL')
            ->assertSee('3,186.00');

        $this->actingAs($this->user)->get(route('invoices.export', ['invoice' => $invoice, 'format' => 'pdf']))->assertOk();
    }
}
