<?php

namespace Tests\Feature\Purchasing;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Master\Services\GstTaxCalculationService;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Purchasing\Models\PurchaseOrder;
use App\Domains\Purchasing\Models\PurchaseOrderItem;
use App\Domains\Purchasing\Services\PurchaseOrderService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PurchaseOrderRoundOffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'purchase-orders.view',
            'purchase-orders.create',
            'purchase-orders.edit',
            'purchase-orders.manage',
            'purchases.view',
            'purchases.edit',
            'purchases.manage',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
    }

    protected function makeUser(): User
    {
        $company = Company::firstOrCreate(
            ['code' => 'POCO'],
            ['name' => 'PO Round Co', 'currency' => 'INR', 'is_active' => true]
        );

        $user = User::factory()->create(['company_id' => $company->id]);
        $user->givePermissionTo([
            'purchase-orders.view',
            'purchase-orders.create',
            'purchase-orders.edit',
            'purchase-orders.manage',
            'purchases.view',
            'purchases.edit',
            'purchases.manage',
        ]);

        return $user;
    }

    protected function seedOrder(User $user, float $subtotal, float $tax, float $roundOff = 0.0): PurchaseOrder
    {
        $type = CustomerType::firstOrCreate(['code' => 'SUP'], ['name' => 'Supplier', 'is_active' => true]);
        $supplier = Customer::create([
            'company_id' => $user->company_id,
            'customer_type_id' => $type->id,
            'name' => 'Sony India P Ltd',
            'code' => 'SUP-RND-1',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'is_active' => true,
        ]);

        $branch = Branch::firstOrCreate(
            ['code' => 'BR-RND'],
            [
                'company_id' => $user->company_id,
                'name' => 'Round Branch',
                'is_active' => true,
            ]
        );

        $warehouse = Warehouse::firstOrCreate(
            ['code' => 'MAIN-RND'],
            [
                'company_id' => $user->company_id,
                'branch_id' => $branch->id,
                'name' => 'Main Location',
                'is_active' => true,
            ]
        );

        $uom = Uom::firstOrCreate(['code' => 'NOS'], ['name' => 'Numbers', 'is_active' => true]);
        $product = Product::firstOrCreate(
            ['sku' => 'RND-SKU-1'],
            [
                'company_id' => $user->company_id,
                'name' => 'Round Test Product',
                'serial_no' => 'SN-RND-1',
                'base_uom_id' => $uom->id,
                'purchase_price' => 100,
                'selling_price' => 120,
                'tax_rate' => 0,
                'is_active' => true,
            ]
        );

        $before = round($subtotal + $tax, 2);
        $grand = round($before + $roundOff, 2);

        $order = PurchaseOrder::create([
            'company_id' => $user->company_id,
            'warehouse_id' => $warehouse->id,
            'supplier_id' => $supplier->id,
            'po_no' => 'PO-RND-01-26/27',
            'po_date' => now()->toDateString(),
            'status' => 'approved',
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'freight_total' => 0,
            'round_off' => $roundOff,
            'grand_total' => $grand,
            'created_by' => $user->id,
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $order->id,
            'product_id' => $product->id,
            'uom_id' => $uom->id,
            'quantity' => 1,
            'received_qty' => 0,
            'unit_cost' => $subtotal,
            'tax_percent' => 0,
            'line_total' => $before,
        ]);

        return $order->fresh(['items', 'supplier', 'warehouse']);
    }

    public function test_show_heals_zero_round_off_so_grand_total_is_nearest_rupee(): void
    {
        $user = $this->makeUser();
        $order = $this->seedOrder($user, 1520999.97, 0, 0);

        $this->assertSame('1520999.97', number_format((float) $order->grand_total, 2, '.', ''));

        $response = $this->actingAs($user)->get(route('purchasing.orders.show', $order));
        $response->assertOk();
        $response->assertSee('₹1,521,000.00');
        $response->assertSee('Round Off');

        $order->refresh();
        $expectedRound = GstTaxCalculationService::computeRoundOff(1520999.97);
        $this->assertEqualsWithDelta($expectedRound, (float) $order->round_off, 0.001);
        $this->assertEqualsWithDelta(1521000.0, (float) $order->grand_total, 0.001);

        // Existing action links must remain intact.
        $response->assertSee(route('purchasing.orders.edit', $order), false);
        $response->assertSee(route('purchasing.orders.preview', $order), false);
        $response->assertSee(route('purchasing.orders.index'), false);
        $response->assertSee(route('purchasing.orders.receive', $order), false);
    }

    public function test_update_with_zero_round_off_applies_auto_round(): void
    {
        $user = $this->makeUser();
        $service = app(PurchaseOrderService::class);

        $order = $this->seedOrder($user, 100.40, 0, 0);
        $item = $order->items->first();

        $updated = $service->update($order, [
            'supplier_id' => $order->supplier_id,
            'warehouse_id' => $order->warehouse_id,
            'po_date' => $order->po_date->toDateString(),
            'round_off' => 0,
            'is_freight_applicable' => false,
            'items' => [[
                'product_id' => $item->product_id,
                'uom_id' => $item->uom_id,
                'quantity' => 1,
                'unit_cost' => 100.60,
                'tax_percent' => 0,
                'cgst_percent' => 0,
                'sgst_percent' => 0,
            ]],
        ], $user);

        $this->assertEqualsWithDelta(0.40, (float) $updated->round_off, 0.001);
        $this->assertEqualsWithDelta(101.0, (float) $updated->grand_total, 0.001);
    }

    public function test_manual_non_zero_round_off_is_preserved(): void
    {
        $user = $this->makeUser();
        $service = app(PurchaseOrderService::class);
        $order = $this->seedOrder($user, 100.00, 0, 0);
        $item = $order->items->first();

        $updated = $service->update($order, [
            'supplier_id' => $order->supplier_id,
            'warehouse_id' => $order->warehouse_id,
            'po_date' => $order->po_date->toDateString(),
            'round_off' => 0.25,
            'is_freight_applicable' => false,
            'items' => [[
                'product_id' => $item->product_id,
                'uom_id' => $item->uom_id,
                'quantity' => 1,
                'unit_cost' => 100.00,
                'tax_percent' => 0,
                'cgst_percent' => 0,
                'sgst_percent' => 0,
            ]],
        ], $user);

        $this->assertEqualsWithDelta(0.25, (float) $updated->round_off, 0.001);
        $this->assertEqualsWithDelta(100.25, (float) $updated->grand_total, 0.001);
    }
}
