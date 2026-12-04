<?php

namespace Tests\Feature\Sales;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Purchasing\Models\PurchaseInvoice;
use App\Domains\Purchasing\Models\PurchaseInvoiceItem;
use App\Domains\Purchasing\Models\PurchaseOrder;
use App\Domains\Purchasing\Models\PurchaseOrderItem;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Domains\Sales\Models\ProformaInvoice;
use App\Domains\Sales\Models\ProformaInvoiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductImageDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Company $company;
    protected Customer $customer;
    protected Customer $supplier;
    protected Uom $uom;
    protected Product $productWithImage;
    protected Product $productWithoutImage;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($role);

        $this->company = Company::create([
            'name' => 'Test Corp',
            'code' => 'TST-01',
            'state' => 'Maharashtra',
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

        $branch = Branch::create([
            'company_id' => $this->company->id,
            'name' => 'Main Branch',
            'code' => 'MB-01',
            'is_active' => true,
        ]);

        Warehouse::create([
            'company_id' => $this->company->id,
            'branch_id' => $branch->id,
            'name' => 'Main WH',
            'code' => 'WH-01',
            'is_active' => true,
        ]);

        $customerType = CustomerType::create([
            'name' => 'Standard',
            'code' => 'STD-01',
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Alpha Buyer',
            'code' => 'CUST-01',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'state' => 'Maharashtra',
            'is_active' => true,
        ]);

        $this->supplier = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $customerType->id,
            'name' => 'Beta Supplier',
            'code' => 'SUPP-01',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'state' => 'Maharashtra',
            'is_active' => true,
        ]);

        $this->uom = Uom::create([
            'name' => 'Piece',
            'code' => 'PCS',
            'is_active' => true,
        ]);

        $this->productWithImage = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Camera Pro',
            'sku' => 'CAM-01',
            'serial_no' => 'SER-CAM-01',
            'base_uom_id' => $this->uom->id,
            'selling_price' => 5000,
            'purchase_price' => 4000,
            'tax_rate' => 18,
            'image_path' => 'products/camera-pro.jpg',
            'is_active' => true,
        ]);

        $this->productWithoutImage = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Basic Cable',
            'sku' => 'CAB-01',
            'serial_no' => 'SER-CAB-01',
            'base_uom_id' => $this->uom->id,
            'selling_price' => 100,
            'purchase_price' => 60,
            'tax_rate' => 5,
            'image_path' => null,
            'is_active' => true,
        ]);
    }

    public function test_product_image_url_accessor_and_order_search_api(): void
    {
        $this->assertStringEndsWith('/storage/products/camera-pro.jpg', (string) $this->productWithImage->image_url);
        $this->assertNull($this->productWithoutImage->image_url);

        $response = $this->actingAs($this->adminUser)
            ->getJson(route('orders.search.products', ['q' => 'Camera']));

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertNotEmpty($data);
        $this->assertStringEndsWith('/storage/products/camera-pro.jpg', (string) ($data[0]['image_url'] ?? ''));

        $noImgResponse = $this->actingAs($this->adminUser)
            ->getJson(route('orders.search.products', ['q' => 'Basic Cable']));
        $noImgResponse->assertStatus(200);
        $this->assertNull($noImgResponse->json()[0]['image_url'] ?? null);
    }

    public function test_book_order_create_edit_and_show_include_product_image_and_lightbox(): void
    {
        $this->actingAs($this->adminUser)
            ->get(route('orders.create'))
            ->assertStatus(200)
            ->assertSee('open-image-lightbox');

        $order = Order::create([
            'company_id' => $this->company->id,
            'order_no' => 'ORD-IMG-01',
            'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'status' => 'draft',
            'subtotal' => 5000,
            'tax_amount' => 900,
            'grand_total' => 5900,
            'created_by' => $this->adminUser->id,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->productWithImage->id,
            'uom_id' => $this->uom->id,
            'quantity' => 1,
            'unit_price' => 5000,
            'line_total' => 5000,
        ]);

        $this->actingAs($this->adminUser)
            ->get(route('orders.edit', $order))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');

        $this->actingAs($this->adminUser)
            ->get(route('orders.show', $order))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');
    }

    public function test_all_other_sales_and_purchasing_forms_and_views_include_product_images(): void
    {
        // Quotation create
        $this->actingAs($this->adminUser)
            ->get(route('quotations.create'))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');

        // Proforma Invoice create & show
        $this->actingAs($this->adminUser)
            ->get(route('proforma-invoices.create'))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');

        $proforma = ProformaInvoice::create([
            'company_id' => $this->company->id,
            'proforma_no' => 'PI-IMG-01',
            'customer_id' => $this->customer->id,
            'invoice_date' => now()->toDateString(),
            'status' => 'draft',
            'subtotal' => 5000,
            'taxable_amount' => 5000,
            'tax_amount' => 900,
            'grand_total' => 5900,
            'created_by' => $this->adminUser->id,
        ]);
        ProformaInvoiceItem::create([
            'proforma_invoice_id' => $proforma->id,
            'product_id' => $this->productWithImage->id,
            'uom_id' => $this->uom->id,
            'quantity' => 1,
            'unit_price' => 5000,
            'entered_unit_price' => 5000,
            'line_total' => 5900,
        ]);
        $this->actingAs($this->adminUser)
            ->get(route('proforma-invoices.show', $proforma))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');

        // Tax Invoice create & show
        $this->actingAs($this->adminUser)
            ->get(route('invoices.create'))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');

        $invoice = Invoice::create([
            'company_id' => $this->company->id,
            'invoice_no' => 'INV-IMG-01',
            'customer_id' => $this->customer->id,
            'invoice_date' => now()->toDateString(),
            'status' => 'draft',
            'subtotal' => 5000,
            'taxable_amount' => 5000,
            'tax_amount' => 900,
            'grand_total' => 5900,
        ]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'product_id' => $this->productWithImage->id,
            'uom_id' => $this->uom->id,
            'quantity' => 1,
            'unit_price' => 5000,
            'entered_unit_price' => 5000,
            'line_total' => 5900,
        ]);
        $this->actingAs($this->adminUser)
            ->get(route('invoices.show', $invoice))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');

        // Purchase Order create & show
        $this->actingAs($this->adminUser)
            ->get(route('purchasing.orders.create'))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');

        $po = PurchaseOrder::create([
            'company_id' => $this->company->id,
            'po_no' => 'PO-IMG-01',
            'supplier_id' => $this->supplier->id,
            'po_date' => now()->toDateString(),
            'status' => 'draft',
            'subtotal' => 4000,
            'tax_amount' => 720,
            'grand_total' => 4720,
            'created_by' => $this->adminUser->id,
        ]);
        PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'product_id' => $this->productWithImage->id,
            'uom_id' => $this->uom->id,
            'quantity' => 1,
            'unit_cost' => 4000,
            'line_total' => 4000,
        ]);
        $this->actingAs($this->adminUser)
            ->get(route('purchasing.orders.show', $po))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');

        // Purchase Invoice create & show
        $this->actingAs($this->adminUser)
            ->get(route('purchasing.invoices.create'))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');

        $pi = PurchaseInvoice::create([
            'company_id' => $this->company->id,
            'supplier_id' => $this->supplier->id,
            'invoice_no' => 'PINV-IMG-01',
            'invoice_date' => now()->toDateString(),
            'status' => 'draft',
            'subtotal' => 4000,
            'total_amount' => 4720,
            'grand_total' => 4720,
            'created_by' => $this->adminUser->id,
        ]);
        PurchaseInvoiceItem::create([
            'purchase_invoice_id' => $pi->id,
            'product_id' => $this->productWithImage->id,
            'uom_id' => $this->uom->id,
            'quantity' => 1,
            'unit_cost' => 4000,
            'line_total' => 4000,
        ]);
        $this->actingAs($this->adminUser)
            ->get(route('purchasing.invoices.show', $pi))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');

        // Delivery Challan create
        $this->actingAs($this->adminUser)
            ->get(route('delivery-challans.create'))
            ->assertStatus(200)
            ->assertSee('camera-pro.jpg');

        // Product Details (show) page with and without image
        $this->actingAs($this->adminUser)
            ->get(route('masters.products.show', $this->productWithImage))
            ->assertStatus(200)
            ->assertSee('Product Image')
            ->assertSee('camera-pro.jpg');

        $this->actingAs($this->adminUser)
            ->get(route('masters.products.show', $this->productWithoutImage))
            ->assertStatus(200)
            ->assertSee('Product Image')
            ->assertSee('No product image available');
    }
}
