<?php

namespace Tests\Feature\Sales;

use App\Domains\Inventory\Models\StockLevel;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Purchasing\Models\PurchaseInvoice;
use App\Domains\Purchasing\Models\ReceiptNote;
use App\Domains\Purchasing\Services\ReceiptNoteService;
use App\Domains\Sales\Models\DeliveryChallan;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Services\DeliveryChallanService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DeliveryChallanDemoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;
    protected Customer $supplier;
    protected Customer $customer;
    protected Warehouse $warehouse;
    protected Uom $uom;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

        $this->company = Company::create([
            'name' => 'Avit Digital',
            'code' => 'AVIT',
            'is_active' => true,
        ]);

        $this->user = User::factory()->create(['company_id' => $this->company->id]);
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
            'name' => 'HQ',
            'code' => 'HQ',
            'company_id' => $this->company->id,
            'is_active' => true,
        ]);

        $this->warehouse = Warehouse::create([
            'name' => 'Main WH',
            'code' => 'MWH',
            'company_id' => $this->company->id,
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);

        $vendorType = CustomerType::firstOrCreate(['code' => 'VENDOR'], ['name' => 'Vendor', 'is_active' => true]);
        $debtorType = CustomerType::firstOrCreate(['code' => 'DEBTOR'], ['name' => 'Debtor', 'is_active' => true]);

        $this->supplier = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $vendorType->id,
            'name' => 'Distributor A',
            'code' => 'DIST-A',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $debtorType->id,
            'name' => 'Customer C',
            'code' => 'CUST-C',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'is_active' => true,
        ]);

        $this->uom = Uom::firstOrCreate(['code' => 'PCS'], ['name' => 'Pieces', 'is_active' => true]);

        $this->product = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Demo iPhone',
            'sku' => 'IPHONE-DEMO',
            'serial_no' => 'SN-IPHONE-DEMO-001',
            'base_uom_id' => $this->uom->id,
            'purchase_price' => 1000,
            'selling_price' => 1200,
            'is_active' => true,
            'is_hidden' => false,
        ]);
    }

    public function test_demo_inward_outward_partial_return_and_distributor_return_without_accounting(): void
    {
        /** @var ReceiptNoteService $rnService */
        $rnService = app(ReceiptNoteService::class);
        /** @var DeliveryChallanService $dcService */
        $dcService = app(DeliveryChallanService::class);

        // Stage 1 — Distributor inward (demo RN)
        $rn = $rnService->createReceiptNote([
            'receipt_type' => ReceiptNote::TYPE_DEMO,
            'party_type' => 'distributor',
            'purpose' => 'Demo stock from distributor',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'receipt_date' => now()->toDateString(),
            'confirm_immediately' => true,
            'items' => [[
                'product_id' => $this->product->id,
                'uom_id' => $this->uom->id,
                'received_qty' => 5,
                'challan_qty' => 5,
                'condition' => 'good',
            ]],
        ], $this->user);

        $this->assertTrue($rn->isReceived());
        $this->assertSame(ReceiptNote::TYPE_DEMO, $rn->receipt_type);
        $this->assertSame(5.0, (float) StockLevel::query()
            ->where('warehouse_id', $this->warehouse->id)
            ->where('product_id', $this->product->id)
            ->value('quantity'));
        $this->assertTrue(StockMovement::query()->where('reference_type', $rn->getMorphClass())->where('type', 'receipt_note')->exists());
        $this->assertSame(0, PurchaseInvoice::query()->where('receipt_note_id', $rn->id)->count());

        // Stage 2 — Issue to customer
        $dc = $dcService->create([
            'challan_type' => DeliveryChallan::TYPE_DEMO,
            'party_type' => 'customer',
            'purpose' => 'Customer testing',
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'reference_receipt_note_id' => $rn->id,
            'challan_date' => now()->toDateString(),
            'expected_return_date' => now()->addDays(7)->toDateString(),
            'dispatch_immediately' => true,
            'items' => [[
                'product_id' => $this->product->id,
                'uom_id' => $this->uom->id,
                'quantity' => 5,
                'condition' => 'good',
            ]],
        ], $this->user);

        $this->assertTrue($dc->isDispatched());
        $this->assertSame(0.0, (float) StockLevel::query()
            ->where('warehouse_id', $this->warehouse->id)
            ->where('product_id', $this->product->id)
            ->value('quantity'));
        $this->assertTrue(StockMovement::query()->where('reference_type', $dc->getMorphClass())->where('type', 'delivery_challan')->exists());
        $this->assertSame(0, Invoice::query()->where('customer_id', $this->customer->id)->count());

        // Stage 3 — Partial customer return (3 of 5)
        $dcItemId = $dc->items()->first()->id;
        $returnRn = $rnService->createReceiptNote([
            'receipt_type' => ReceiptNote::TYPE_CUSTOMER_RETURN,
            'party_type' => 'customer',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'reference_delivery_challan_id' => $dc->id,
            'receipt_date' => now()->toDateString(),
            'confirm_immediately' => true,
            'purpose' => 'Partial return from customer',
            'items' => [[
                'product_id' => $this->product->id,
                'uom_id' => $this->uom->id,
                'received_qty' => 3,
                'delivery_challan_item_id' => $dcItemId,
                'condition' => 'good',
            ]],
        ], $this->user);

        $dc->refresh()->load('items');
        $this->assertSame(3.0, (float) $dc->items->first()->qty_returned);
        $this->assertSame('partially_returned', $dc->status);
        $this->assertSame(3.0, (float) StockLevel::query()
            ->where('warehouse_id', $this->warehouse->id)
            ->where('product_id', $this->product->id)
            ->value('quantity'));
        $this->assertTrue(StockMovement::query()
            ->where('reference_type', $returnRn->getMorphClass())
            ->where('type', 'delivery_challan_return')
            ->exists());

        // Stage 3b — Final customer return (remaining 2)
        $rnService->createReceiptNote([
            'receipt_type' => ReceiptNote::TYPE_CUSTOMER_RETURN,
            'party_type' => 'customer',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'reference_delivery_challan_id' => $dc->id,
            'receipt_date' => now()->toDateString(),
            'confirm_immediately' => true,
            'items' => [[
                'product_id' => $this->product->id,
                'uom_id' => $this->uom->id,
                'received_qty' => 2,
                'delivery_challan_item_id' => $dcItemId,
                'condition' => 'good',
            ]],
        ], $this->user);

        $dc->refresh()->load('items');
        $this->assertSame('returned', $dc->status);
        $this->assertSame(0.0, (float) $dc->outstanding_qty);
        $this->assertSame(5.0, (float) StockLevel::query()
            ->where('warehouse_id', $this->warehouse->id)
            ->where('product_id', $this->product->id)
            ->value('quantity'));

        // Stage 4 — Return to distributor
        $rnItemId = $rn->items()->first()->id;
        $returnDc = $dcService->create([
            'challan_type' => DeliveryChallan::TYPE_RETURN_TO_DISTRIBUTOR,
            'party_type' => 'distributor',
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'reference_receipt_note_id' => $rn->id,
            'challan_date' => now()->toDateString(),
            'dispatch_immediately' => true,
            'items' => [[
                'product_id' => $this->product->id,
                'uom_id' => $this->uom->id,
                'quantity' => 5,
                'receipt_note_item_id' => $rnItemId,
            ]],
        ], $this->user);

        $this->assertTrue($returnDc->isDispatched());
        $this->assertSame(0.0, (float) StockLevel::query()
            ->where('warehouse_id', $this->warehouse->id)
            ->where('product_id', $this->product->id)
            ->value('quantity'));

        $rn->refresh();
        $this->assertSame(ReceiptNote::STATUS_FULLY_RETURNED, $rn->status);
        $this->assertSame(0, PurchaseInvoice::count());
        $this->assertSame(0, Invoice::count());
    }

    public function test_cannot_return_more_than_issued_on_delivery_challan(): void
    {
        $rnService = app(ReceiptNoteService::class);
        $dcService = app(DeliveryChallanService::class);

        $rnService->createReceiptNote([
            'receipt_type' => ReceiptNote::TYPE_DEMO,
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'receipt_date' => now()->toDateString(),
            'confirm_immediately' => true,
            'items' => [['product_id' => $this->product->id, 'uom_id' => $this->uom->id, 'received_qty' => 2]],
        ], $this->user);

        $dc = $dcService->create([
            'challan_type' => DeliveryChallan::TYPE_DEMO,
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'challan_date' => now()->toDateString(),
            'dispatch_immediately' => true,
            'items' => [['product_id' => $this->product->id, 'uom_id' => $this->uom->id, 'quantity' => 2]],
        ], $this->user);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $rnService->createReceiptNote([
            'receipt_type' => ReceiptNote::TYPE_CUSTOMER_RETURN,
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'reference_delivery_challan_id' => $dc->id,
            'receipt_date' => now()->toDateString(),
            'confirm_immediately' => true,
            'items' => [[
                'product_id' => $this->product->id,
                'uom_id' => $this->uom->id,
                'received_qty' => 3,
                'delivery_challan_item_id' => $dc->items()->first()->id,
            ]],
        ], $this->user);
    }
}
