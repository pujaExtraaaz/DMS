<?php

namespace Tests\Feature\Payment;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Payment\Models\CreditNote;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CreditNoteLinkedInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Company $companyA;
    protected Company $companyB;
    protected Customer $customerA;
    protected Customer $customerB;
    protected Customer $customerNoInv;
    protected Invoice $invA1;
    protected Invoice $invA2;
    protected Invoice $invACancelled;
    protected Invoice $invB1;
    protected Invoice $invOtherCompany;
    protected Product $product;
    protected Uom $uom;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($role);

        $this->companyA = Company::create([
            'name' => 'Alpha Co',
            'code' => 'ALP-01',
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->companyB = Company::create([
            'name' => 'Beta Co',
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

        $customerType = CustomerType::create([
            'name' => 'Retail',
            'code' => 'RET-01',
            'is_active' => true,
        ]);

        $this->customerA = Customer::create([
            'company_id' => $this->companyA->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Mama Ji Di Hatti',
            'code' => 'CUST-A',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'is_active' => true,
        ]);

        $this->customerB = Customer::create([
            'company_id' => $this->companyA->id,
            'customer_type_id' => $customerType->id,
            'name' => 'C. D Plaza',
            'code' => 'CUST-B',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'is_active' => true,
        ]);

        $this->customerNoInv = Customer::create([
            'company_id' => $this->companyA->id,
            'customer_type_id' => $customerType->id,
            'name' => 'No Invoice Party',
            'code' => 'CUST-EMPTY',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'is_active' => true,
        ]);

        $this->invA1 = Invoice::create([
            'company_id' => $this->companyA->id,
            'invoice_no' => 'INV-MAMA-001',
            'customer_id' => $this->customerA->id,
            'invoice_date' => '2026-11-10',
            'grand_total' => 10000.00,
            'paid_amount' => 4000.00,
            'status' => 'posted',
        ]);

        $this->invA2 = Invoice::create([
            'company_id' => $this->companyA->id,
            'invoice_no' => 'INV-MAMA-002',
            'customer_id' => $this->customerA->id,
            'invoice_date' => '2026-11-15',
            'grand_total' => 5000.00,
            'paid_amount' => 0.00,
            'status' => 'posted',
        ]);

        $this->invACancelled = Invoice::create([
            'company_id' => $this->companyA->id,
            'invoice_no' => 'INV-MAMA-CANCEL',
            'customer_id' => $this->customerA->id,
            'invoice_date' => '2026-11-16',
            'grand_total' => 2000.00,
            'paid_amount' => 0.00,
            'status' => 'cancelled',
        ]);

        $this->invB1 = Invoice::create([
            'company_id' => $this->companyA->id,
            'invoice_no' => 'INV-CDPLAZA-001',
            'customer_id' => $this->customerB->id,
            'invoice_date' => '2026-11-18',
            'grand_total' => 7500.00,
            'paid_amount' => 0.00,
            'status' => 'posted',
        ]);

        $this->invOtherCompany = Invoice::create([
            'company_id' => $this->companyB->id,
            'invoice_no' => 'INV-OTHER-COMP',
            'customer_id' => $this->customerA->id,
            'invoice_date' => '2026-11-19',
            'grand_total' => 3000.00,
            'paid_amount' => 0.00,
            'status' => 'posted',
        ]);

        $this->uom = Uom::create([
            'name' => 'Piece',
            'code' => 'PCS',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'company_id' => $this->companyA->id,
            'name' => 'Sample Item',
            'sku' => 'SMP-01',
            'serial_no' => 'SER-SMP-01',
            'base_uom_id' => $this->uom->id,
            'is_active' => true,
        ]);
    }

    public function test_customer_invoices_endpoint_filters_strictly_by_customer_company_and_status(): void
    {
        // Customer A -> only Customer A's non-cancelled invoices in Company A
        $resA = $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.customer-invoices', $this->customerA));

        $resA->assertStatus(200);
        $listA = $resA->json('invoices');
        $this->assertCount(2, $listA);
        $idsA = collect($listA)->pluck('id')->all();
        $this->assertContains((string) $this->invA1->id, $idsA);
        $this->assertContains((string) $this->invA2->id, $idsA);
        $this->assertNotContains((string) $this->invACancelled->id, $idsA);
        $this->assertNotContains((string) $this->invB1->id, $idsA);
        $this->assertNotContains((string) $this->invOtherCompany->id, $idsA);

        $first = collect($listA)->firstWhere('id', (string) $this->invA1->id);
        $this->assertEquals(6000.0, (float) $first['outstanding_amount']);
        $this->assertStringContainsString('INV-MAMA-001', $first['label']);
        $this->assertStringContainsString('Mama Ji Di Hatti', $first['label']);

        // Customer B -> only Customer B's invoices
        $resB = $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.customer-invoices', $this->customerB));

        $resB->assertStatus(200);
        $listB = $resB->json('invoices');
        $this->assertCount(1, $listB);
        $this->assertEquals((string) $this->invB1->id, $listB[0]['id']);

        // Customer with no invoices -> empty list
        $resEmpty = $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.customer-invoices', $this->customerNoInv));

        $resEmpty->assertStatus(200);
        $this->assertCount(0, $resEmpty->json('invoices'));
    }

    public function test_search_by_invoice_number_is_restricted_to_selected_customer(): void
    {
        $res = $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.customer-invoices', [
                'customer' => $this->customerA,
                'q' => 'INV-CDPLAZA',
            ]));

        $res->assertStatus(200);
        $this->assertCount(0, $res->json('invoices'));

        $resMatch = $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.customer-invoices', [
                'customer' => $this->customerA,
                'q' => 'MAMA-002',
            ]));

        $resMatch->assertStatus(200);
        $this->assertCount(1, $resMatch->json('invoices'));
        $this->assertEquals((string) $this->invA2->id, $resMatch->json('invoices.0.id'));
    }

    public function test_credit_note_create_form_no_customer_selected_has_no_other_customers_invoices(): void
    {
        $this->actingAs($this->adminUser)
            ->get(route('credit-notes.create'))
            ->assertStatus(200)
            ->assertSee('Select customer first')
            ->assertDontSee('INV-MAMA-001')
            ->assertDontSee('INV-CDPLAZA-001');

        $this->actingAs($this->adminUser)
            ->get(route('credit-notes.create', ['customer_id' => $this->customerA->id]))
            ->assertStatus(200)
            ->assertSee('INV-MAMA-001')
            ->assertDontSee('INV-CDPLAZA-001')
            ->assertDontSee('INV-MAMA-CANCEL');
    }

    public function test_store_rejects_mismatched_customer_or_cancelled_invoice(): void
    {
        $mismatch = $this->actingAs($this->adminUser)
            ->post(route('credit-notes.store'), [
                'customer_id' => $this->customerA->id,
                'invoice_id' => $this->invB1->id,
                'credit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 1,
                        'unit_price' => 100,
                    ],
                ],
            ]);
        $mismatch->assertSessionHasErrors('invoice_id');

        $cancelled = $this->actingAs($this->adminUser)
            ->post(route('credit-notes.store'), [
                'customer_id' => $this->customerA->id,
                'invoice_id' => $this->invACancelled->id,
                'credit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 1,
                        'unit_price' => 100,
                    ],
                ],
            ]);
        $cancelled->assertSessionHasErrors('invoice_id');

        $valid = $this->actingAs($this->adminUser)
            ->post(route('credit-notes.store'), [
                'customer_id' => $this->customerA->id,
                'invoice_id' => $this->invA1->id,
                'credit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 1,
                        'unit_price' => 200,
                    ],
                ],
            ]);
        $cn = CreditNote::first();
        $this->assertNotNull($cn);
        $valid->assertRedirect(route('credit-notes.show', $cn));
        $this->assertEquals($this->invA1->id, $cn->invoice_id);
        $this->assertEquals($this->customerA->id, $cn->customer_id);
    }

    public function test_invoice_details_returns_all_items_for_single_and_multi_item_invoices(): void
    {
        $product2 = Product::create([
            'company_id' => $this->companyA->id,
            'name' => 'Second Item',
            'sku' => 'SMP-02',
            'serial_no' => 'SER-SMP-02',
            'base_uom_id' => $this->uom->id,
            'is_active' => true,
        ]);

        InvoiceItem::create([
            'invoice_id' => $this->invA1->id,
            'product_id' => $this->product->id,
            'uom_id' => $this->uom->id,
            'description' => 'First line item',
            'quantity' => 5,
            'unit_price' => 100.00,
            'discount_amount' => 50.00,
            'taxable_amount' => 450.00,
            'tax_rate' => 18.00,
            'tax_amount' => 81.00,
            'line_total' => 531.00,
        ]);

        InvoiceItem::create([
            'invoice_id' => $this->invA1->id,
            'product_id' => $product2->id,
            'uom_id' => $this->uom->id,
            'description' => 'Second line item',
            'quantity' => 2,
            'unit_price' => 250.00,
            'discount_amount' => 0.00,
            'taxable_amount' => 500.00,
            'tax_rate' => 12.00,
            'tax_amount' => 60.00,
            'line_total' => 560.00,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.invoice-details', $this->invA1));

        $response->assertOk()
            ->assertJsonPath('invoice.id', (string) $this->invA1->id)
            ->assertJsonPath('invoice.invoice_no', 'INV-MAMA-001')
            ->assertJsonCount(2, 'items');

        $items = $response->json('items');
        $this->assertEquals($this->product->id, $items[0]['product_id']);
        $this->assertEquals($this->uom->id, $items[0]['uom_id']);
        $this->assertEquals(5.0, (float) $items[0]['original_qty']);
        $this->assertEquals(0.0, (float) $items[0]['credited_qty']);
        $this->assertEquals(5.0, (float) $items[0]['remaining_qty']);
        $this->assertEquals(90.0, (float) $items[0]['unit_price']);
        $this->assertEquals(18.0, (float) $items[0]['tax_rate']);
        $this->assertEquals(81.0, (float) $items[0]['tax_amount']);
        $this->assertEquals(531.0, (float) $items[0]['line_total']);
        $this->assertEquals('First line item', $items[0]['description']);

        $this->assertEquals($product2->id, $items[1]['product_id']);
        $this->assertEquals(2.0, (float) $items[1]['original_qty']);
        $this->assertEquals(250.0, (float) $items[1]['unit_price']);
        $this->assertEquals(12.0, (float) $items[1]['tax_rate']);

        // Cancelled invoice and other company invoice should be rejected
        $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.invoice-details', $this->invACancelled))
            ->assertStatus(422);

        $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.invoice-details', $this->invOtherCompany))
            ->assertStatus(403);
    }

    public function test_partial_credit_note_reduces_remaining_qty_and_rejects_excess(): void
    {
        $product2 = Product::create([
            'company_id' => $this->companyA->id,
            'name' => 'Second Item',
            'sku' => 'SMP-02',
            'serial_no' => 'SER-SMP-02',
            'base_uom_id' => $this->uom->id,
            'is_active' => true,
        ]);

        InvoiceItem::create([
            'invoice_id' => $this->invA2->id,
            'product_id' => $this->product->id,
            'uom_id' => $this->uom->id,
            'description' => 'Item 1',
            'quantity' => 4,
            'unit_price' => 100.00,
            'taxable_amount' => 400.00,
            'tax_rate' => 18.00,
            'tax_amount' => 72.00,
            'line_total' => 472.00,
        ]);

        InvoiceItem::create([
            'invoice_id' => $this->invA2->id,
            'product_id' => $product2->id,
            'uom_id' => $this->uom->id,
            'description' => 'Item 2',
            'quantity' => 3,
            'unit_price' => 200.00,
            'taxable_amount' => 600.00,
            'tax_rate' => 18.00,
            'tax_amount' => 108.00,
            'line_total' => 708.00,
        ]);

        // Create a partial credit note for 2 units of product 1
        $this->actingAs($this->adminUser)
            ->post(route('credit-notes.store'), [
                'customer_id' => $this->customerA->id,
                'invoice_id' => $this->invA2->id,
                'credit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 2,
                        'unit_price' => 100,
                        'tax_amount' => 36,
                    ],
                ],
            ])
            ->assertRedirect();

        // Subsequent details call should show 2 credited and 2 remaining for product 1, 3 remaining for product 2
        $details = $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.invoice-details', $this->invA2))
            ->assertOk()
            ->json('items');

        $this->assertEquals(2.0, (float) $details[0]['credited_qty']);
        $this->assertEquals(2.0, (float) $details[0]['remaining_qty']);
        $this->assertEquals(36.0, (float) $details[0]['tax_amount']);
        $this->assertEquals(236.0, (float) $details[0]['line_total']);

        $this->assertEquals(0.0, (float) $details[1]['credited_qty']);
        $this->assertEquals(3.0, (float) $details[1]['remaining_qty']);

        // Attempting to credit 3 units of product 1 (only 2 remaining) must fail validation
        $this->actingAs($this->adminUser)
            ->post(route('credit-notes.store'), [
                'customer_id' => $this->customerA->id,
                'invoice_id' => $this->invA2->id,
                'credit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 3,
                        'unit_price' => 100,
                    ],
                ],
            ])
            ->assertSessionHasErrors(['items.0.quantity']);
    }

    public function test_credit_notes_create_prepopulates_initial_lines_for_invoice_id(): void
    {
        InvoiceItem::create([
            'invoice_id' => $this->invA1->id,
            'product_id' => $this->product->id,
            'uom_id' => $this->uom->id,
            'description' => 'Preloaded line',
            'quantity' => 2,
            'unit_price' => 150.00,
            'taxable_amount' => 300.00,
            'tax_rate' => 18.00,
            'tax_amount' => 54.00,
            'line_total' => 354.00,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('credit-notes.create', [
                'customer_id' => $this->customerA->id,
                'invoice_id' => $this->invA1->id,
            ]));

        $response->assertOk()
            ->assertViewHas('initialLines', function (array $lines) {
                return count($lines) === 1
                    && (int) $lines[0]['product_id'] === $this->product->id
                    && (float) $lines[0]['remaining_qty'] === 2.0
                    && $lines[0]['description'] === 'Preloaded line';
            });
    }

    public function test_product_uoms_endpoint_and_create_view_expose_base_and_alternate_uoms(): void
    {
        $boxUom = Uom::create([
            'name' => 'Box',
            'code' => 'BOX',
            'is_active' => true,
        ]);

        $multiUomProduct = Product::create([
            'company_id' => $this->companyA->id,
            'name' => 'Multi Unit Item',
            'sku' => 'MUI-01',
            'serial_no' => 'SER-MUI-01',
            'base_uom_id' => $this->uom->id,
            'alternate_uom_id' => $boxUom->id,
            'conversion_factor' => 12,
            'is_active' => true,
        ]);

        // Product with base UOM only
        $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.product-uoms', $this->product))
            ->assertOk()
            ->assertJsonPath('product_id', (string) $this->product->id)
            ->assertJsonPath('base_uom_id', (string) $this->uom->id)
            ->assertJsonCount(1, 'allowed_uoms')
            ->assertJsonPath('allowed_uoms.0.id', (string) $this->uom->id)
            ->assertJsonPath('allowed_uoms.0.code', 'PCS');

        // Product with base + alternate UOM
        $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.product-uoms', $multiUomProduct))
            ->assertOk()
            ->assertJsonPath('base_uom_id', (string) $this->uom->id)
            ->assertJsonPath('alternate_uom_id', (string) $boxUom->id)
            ->assertJsonCount(2, 'allowed_uoms')
            ->assertJsonPath('allowed_uoms.0.code', 'PCS')
            ->assertJsonPath('allowed_uoms.1.code', 'BOX');

        // Create view passes productUomsMap containing both products
        $this->actingAs($this->adminUser)
            ->get(route('credit-notes.create'))
            ->assertOk()
            ->assertViewHas('productUomsMap', function (array $map) use ($multiUomProduct, $boxUom) {
                $p1 = $map[(string) $this->product->id] ?? null;
                $p2 = $map[(string) $multiUomProduct->id] ?? null;

                return $p1 !== null
                    && $p1['base_uom_id'] === (string) $this->uom->id
                    && count($p1['allowed_uoms']) === 1
                    && $p2 !== null
                    && $p2['base_uom_id'] === (string) $this->uom->id
                    && $p2['alternate_uom_id'] === (string) $boxUom->id
                    && count($p2['allowed_uoms']) === 2;
            });
    }

    public function test_store_validates_product_uom_and_saves_selected_base_or_alternate_uom(): void
    {
        $boxUom = Uom::create([
            'name' => 'Box',
            'code' => 'BOX',
            'is_active' => true,
        ]);

        $otherUom = Uom::create([
            'name' => 'Litre',
            'code' => 'LTR',
            'is_active' => true,
        ]);

        $multiUomProduct = Product::create([
            'company_id' => $this->companyA->id,
            'name' => 'Multi Unit Item',
            'sku' => 'MUI-02',
            'serial_no' => 'SER-MUI-02',
            'base_uom_id' => $this->uom->id,
            'alternate_uom_id' => $boxUom->id,
            'conversion_factor' => 10,
            'is_active' => true,
        ]);

        // Missing UOM for a selected product is rejected
        $this->actingAs($this->adminUser)
            ->post(route('credit-notes.store'), [
                'customer_id' => $this->customerA->id,
                'credit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $multiUomProduct->id,
                        'uom_id' => '',
                        'quantity' => 1,
                        'unit_price' => 100,
                    ],
                ],
            ])
            ->assertSessionHasErrors(['items.0.uom_id']);

        // Disallowed UOM (LTR) for this product is rejected
        $this->actingAs($this->adminUser)
            ->post(route('credit-notes.store'), [
                'customer_id' => $this->customerA->id,
                'credit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $multiUomProduct->id,
                        'uom_id' => $otherUom->id,
                        'quantity' => 1,
                        'unit_price' => 100,
                    ],
                ],
            ])
            ->assertSessionHasErrors(['items.0.uom_id']);

        // Valid multi-line submission: line 1 uses base UOM, line 2 uses alternate UOM
        $response = $this->actingAs($this->adminUser)
            ->post(route('credit-notes.store'), [
                'customer_id' => $this->customerA->id,
                'credit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 2,
                        'unit_price' => 50,
                    ],
                    [
                        'product_id' => $multiUomProduct->id,
                        'uom_id' => $boxUom->id,
                        'quantity' => 1,
                        'unit_price' => 500,
                    ],
                ],
            ]);

        $cn = CreditNote::latest('id')->first();
        $this->assertNotNull($cn);
        $response->assertRedirect(route('credit-notes.show', $cn));
        $this->assertCount(2, $cn->items);
        $this->assertEquals($this->uom->id, $cn->items[0]->uom_id);
        $this->assertEquals($boxUom->id, $cn->items[1]->uom_id);
    }

    public function test_manual_and_linked_credit_notes_calculate_intra_and_inter_state_gst(): void
    {
        $this->companyA->update(['state' => 'Punjab', 'gstin' => '03AAAAA0000A1Z5']);
        $this->customerA->update(['state' => 'Punjab', 'gstin' => '03BBBBB0000B1Z5']);
        $this->customerB->update(['state' => 'Delhi', 'gstin' => '07CCCCC0000C1Z5']);

        $prod5 = Product::create([
            'company_id' => $this->companyA->id,
            'name' => 'GST 5 Item',
            'sku' => 'GST-05',
            'serial_no' => 'SER-GST-05',
            'hsn_code' => '1001',
            'base_uom_id' => $this->uom->id,
            'selling_price' => 200.00,
            'tax_rate' => 5.00,
            'is_active' => true,
        ]);

        $prod18 = Product::create([
            'company_id' => $this->companyA->id,
            'name' => 'GST 18 Item',
            'sku' => 'GST-18',
            'serial_no' => 'SER-GST-18',
            'hsn_code' => '8471',
            'base_uom_id' => $this->uom->id,
            'selling_price' => 1000.00,
            'tax_rate' => 18.00,
            'is_active' => true,
        ]);

        // Product endpoint exposes tax_rate & hsn_code
        $this->actingAs($this->adminUser)
            ->getJson(route('credit-notes.product-uoms', $prod5))
            ->assertOk()
            ->assertJsonPath('tax_rate', 5)
            ->assertJsonPath('hsn_code', '1001');

        // Intra-state manual Credit Note (5% + 18%): CGST + SGST
        $this->actingAs($this->adminUser)
            ->post(route('credit-notes.store'), [
                'customer_id' => $this->customerA->id,
                'credit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $prod5->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 2,
                        'unit_price' => 200,
                        'tax_rate' => 5,
                    ],
                    [
                        'product_id' => $prod18->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 1,
                        'unit_price' => 1000,
                        'tax_rate' => 18,
                    ],
                ],
            ])
            ->assertRedirect();

        $intraCn = CreditNote::latest('id')->first();
        $this->assertEquals('intra', $intraCn->tax_type);
        $this->assertEquals(1400.00, (float) $intraCn->subtotal);
        $this->assertEquals(200.00, (float) $intraCn->tax_amount); // 20 + 180
        $this->assertEquals(100.00, (float) $intraCn->cgst_amount);
        $this->assertEquals(100.00, (float) $intraCn->sgst_amount);
        $this->assertEquals(0.00, (float) $intraCn->igst_amount);
        $this->assertEquals(1600.00, (float) $intraCn->grand_total);

        $this->actingAs($this->adminUser)
            ->get(route('credit-notes.show', $intraCn))
            ->assertOk()
            ->assertSee('Intra-State (CGST + SGST)')
            ->assertSee('5.00%')
            ->assertSee('18.00%');

        // Inter-state manual Credit Note (Delhi customer vs Punjab company): IGST
        $this->actingAs($this->adminUser)
            ->post(route('credit-notes.store'), [
                'customer_id' => $this->customerB->id,
                'credit_note_date' => now()->toDateString(),
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $prod18->id,
                        'uom_id' => $this->uom->id,
                        'quantity' => 1,
                        'unit_price' => 1000,
                        'tax_rate' => 18,
                    ],
                ],
            ])
            ->assertRedirect();

        $interCn = CreditNote::latest('id')->first();
        $this->assertEquals('inter', $interCn->tax_type);
        $this->assertEquals(1000.00, (float) $interCn->subtotal);
        $this->assertEquals(180.00, (float) $interCn->tax_amount);
        $this->assertEquals(0.00, (float) $interCn->cgst_amount);
        $this->assertEquals(0.00, (float) $interCn->sgst_amount);
        $this->assertEquals(180.00, (float) $interCn->igst_amount);
        $this->assertEquals(1180.00, (float) $interCn->grand_total);

        $this->actingAs($this->adminUser)
            ->get(route('credit-notes.show', $interCn))
            ->assertOk()
            ->assertSee('Inter-State (IGST)');
    }

    public function test_credit_note_preview_and_pdf_render_company_gst_words_and_invoice_references(): void
    {
        $this->companyA->update([
            'legal_name' => 'AVIT DIGITAL',
            'address' => 'B-19, 463 Sangat Road, Civil Lines',
            'city' => 'Ludhiana',
            'state' => 'Punjab',
            'pincode' => '141001',
            'phone' => '9646004696',
            'email' => 'info@avitdigital.in',
            'gstin' => '03ABGPG1954N1ZN',
            'pan' => 'ABGPG1954N',
            'bank_name' => 'HDFC BANK',
            'bank_account_no' => '50200088458819',
            'bank_branch' => '1390',
            'bank_ifsc' => 'HDFC0001390',
        ]);

        $this->customerA->update([
            'address' => '6-B Model Town Market',
            'city' => 'Jalandhar',
            'state' => 'Punjab',
            'pincode' => '144001',
            'gstin' => '03AQFPB6456L1ZV',
            'phone' => '+91-9872322311',
            'email' => 'akash@example.com',
        ]);

        $this->invA1->update([
            'order_no' => 'PO-2026-99',
            'dispatch_doc_no' => 'DOC-55',
            'dispatched_through' => 'BlueDart',
            'destination' => 'Jalandhar',
            'payment_terms' => '25 Days',
            'terms_of_delivery' => 'Door Delivery',
            'tax_type' => 'intra',
        ]);

        $prod1 = Product::create([
            'company_id' => $this->companyA->id,
            'name' => 'Watch Model A',
            'sku' => '38203PP01K',
            'serial_no' => 'SER-W-01',
            'hsn_code' => '85176290',
            'base_uom_id' => $this->uom->id,
            'selling_price' => 1000.00,
            'tax_rate' => 18.00,
            'is_active' => true,
        ]);

        InvoiceItem::create([
            'invoice_id' => $this->invA1->id,
            'product_id' => $prod1->id,
            'uom_id' => $this->uom->id,
            'hsn_code' => '85176290',
            'description' => 'Watch Model A',
            'quantity' => 2,
            'unit_price' => 1000.00,
            'discount_type' => 'percent',
            'discount_value' => 10,
            'discount_amount' => 200.00,
            'taxable_amount' => 1800.00,
            'tax_rate' => 18.00,
            'tax_amount' => 324.00,
            'line_total' => 2124.00,
        ]);

        $this->actingAs($this->adminUser)
            ->post(route('credit-notes.store'), [
                'customer_id' => $this->customerA->id,
                'invoice_id' => $this->invA1->id,
                'credit_note_date' => '2026-12-03',
                'reason' => 'return',
                'items' => [
                    [
                        'product_id' => $prod1->id,
                        'uom_id' => $this->uom->id,
                        'hsn_code' => '85176290',
                        'quantity' => 2,
                        'unit_price' => 900.00,
                        'tax_rate' => 18.00,
                    ],
                ],
            ])
            ->assertRedirect();

        $cn = CreditNote::latest('id')->first();

        // Show page exposes Print Preview, Print Credit Note, and Download PDF actions
        $this->actingAs($this->adminUser)
            ->get(route('credit-notes.show', $cn))
            ->assertOk()
            ->assertSee('Print Preview')
            ->assertSee('Print Credit Note')
            ->assertSee('Download PDF');

        // Print Preview renders all required sections
        $this->actingAs($this->adminUser)
            ->get(route('credit-notes.preview', $cn))
            ->assertOk()
            ->assertSee('CREDIT NOTE')
            ->assertSee('Avit Digital')
            ->assertSee('03ABGPG1954N1ZN')
            ->assertSee('ABGPG1954N')
            ->assertSee('Consignee (Ship to)')
            ->assertSee('Buyer (Bill to)')
            ->assertSee('INV-MAMA-001')
            ->assertSee('PO-2026-99')
            ->assertSee('BlueDart')
            ->assertSee('85176290')
            ->assertSee('38203PP01K')
            ->assertSee('CGST')
            ->assertSee('SGST')
            ->assertSee('Hdfc Bank')
            ->assertSee('HDFC0001390')
            ->assertSee('INR Two Thousand One Hundred Twenty Four Only')
            ->assertSee('This is a Computer Generated Document');

        // PDF download returns valid PDF binary
        $pdfResponse = $this->actingAs($this->adminUser)
            ->get(route('credit-notes.pdf', $cn));

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }
}
