<?php

namespace App\Domains\Order\Services;

use App\Domains\Inventory\Models\StockLevel;
use App\Domains\Inventory\Models\StockReservation;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Master\Services\GstTaxCalculationService;
use App\Domains\Master\Services\SalePricingService;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Sales\Services\CreditCheckService;
use App\Domains\Sales\Services\RegionBrandPolicyService;
use App\Models\User;
use App\Support\AuditLogService;
use App\Support\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        protected SalePricingService $salePricingService,
        protected DocumentNumberService $documentNumberService,
        protected AuditLogService $auditLogService,
        protected CreditCheckService $creditCheckService,
        protected RegionBrandPolicyService $regionBrandPolicyService,
    ) {}

    public function create(array $data, User $actor): Order
    {
        return DB::transaction(function () use ($data, $actor) {
            $customer = $this->loadCustomer($data['customer_id']);
            $items = $this->validateItems($data['items']);

            $pricing = $this->salePricingService->price(
                $customer,
                $items,
                (float) ($data['discount_amount'] ?? 0)
            );

            if ((float) ($data['discount_amount'] ?? 0) > $pricing['subtotal']) {
                throw ValidationException::withMessages([
                    'discount_amount' =>
                        'Discount cannot be greater than the order subtotal.',
                ]);
            }

            $actorName = $this->auditLogService->actorName(
                $data['created_by_name'] ?? $actor->name
            );

            $this->regionBrandPolicyService->assertItemsAllowed(
                $customer,
                $items,
                $data['region_override_reason'] ?? null
            );

            $billingAddress = null;
            if (!empty($data['billing_address_id'])) {
                $billingAddress = \App\Domains\Master\Models\PartyAddress::where('id', $data['billing_address_id'])
                    ->where('customer_id', $customer->id)
                    ->first();
                if (!$billingAddress) {
                    throw ValidationException::withMessages([
                        'billing_address_id' => 'The selected billing address does not belong to the selected customer.',
                    ]);
                }
            }
            $shippingAddress = null;
            if (!empty($data['shipping_address_id'])) {
                $shippingAddress = \App\Domains\Master\Models\PartyAddress::where('id', $data['shipping_address_id'])
                    ->where('customer_id', $customer->id)
                    ->first();
                if (!$shippingAddress) {
                    throw ValidationException::withMessages([
                        'shipping_address_id' => 'The selected delivery address does not belong to the selected customer.',
                    ]);
                }
            }

            if (!$billingAddress) {
                $billingAddress = $customer->defaultBillingAddress();
            }
            if (!$shippingAddress) {
                $shippingAddress = $customer->defaultDeliveryAddress() ?? $billingAddress;
            }

            $billingSnapshot = !empty($data['billing_address'])
                ? $data['billing_address']
                : ($billingAddress ? $billingAddress->formatSnapshot() : $customer->address);

            $shippingSnapshot = !empty($data['shipping_address'])
                ? $data['shipping_address']
                : ($shippingAddress ? $shippingAddress->formatSnapshot() : ($billingSnapshot ?: $customer->address));

            $totalBeforeRound = (float) ($pricing['total'] ?? ((float) $pricing['subtotal'] + (float) $pricing['tax']));
            $roundOff = GstTaxCalculationService::resolveRoundOff(
                array_merge($data, ['round_off' => $data['round_off'] ?? $pricing['round_off'] ?? null]),
                $totalBeforeRound
            );
            $grandTotal = round(max(0, $totalBeforeRound + $roundOff), 2);
            $advanceAmount = isset($data['advance_amount']) && $data['advance_amount'] !== null && $data['advance_amount'] !== ''
                ? (float) $data['advance_amount']
                : 0.0;

            if ($advanceAmount < 0) {
                throw ValidationException::withMessages([
                    'advance_amount' => 'Advance amount cannot be negative.',
                ]);
            }

            if ($advanceAmount > $grandTotal) {
                throw ValidationException::withMessages([
                    'advance_amount' => 'Advance amount received cannot exceed the grand total.',
                ]);
            }

            $balanceAmount = round(max(0, $grandTotal - $advanceAmount), 2);
            $advancePercentage = isset($data['advance_percentage']) && $data['advance_percentage'] !== null && $data['advance_percentage'] !== ''
                ? (float) $data['advance_percentage']
                : ($grandTotal > 0 ? round(($advanceAmount / $grandTotal) * 100, 2) : 0.0);

            $salespersonId = !empty($data['salesperson_id']) ? (int) $data['salesperson_id'] : null;
            $salespersonUser = !empty($salespersonId) ? User::find($salespersonId) : null;
            $salespersonName = $salespersonUser?->name ?? ($data['salesperson_name'] ?? null);
            $createdByName = array_key_exists('created_by_name', $data)
                ? (!empty(trim((string)$data['created_by_name'])) ? trim((string)$data['created_by_name']) : null)
                : ($actor->name ?? null);
            $fulfilmentMode = !empty($data['fulfilment_mode']) ? $data['fulfilment_mode'] : null;

            $order = Order::create([
                'order_no' => $this->documentNumberService->nextDocument(
                    $this->documentNumberService->resolveSeries('SO') ? 'SO' : 'ORD',
                    now(),
                    4
                ),
                'customer_id' => $customer->id,
                'billing_address_id' => $billingAddress?->id,
                'shipping_address_id' => $shippingAddress?->id,
                'billing_address' => $billingSnapshot,
                'shipping_address' => $shippingSnapshot,
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'quotation_id' => $data['quotation_id'] ?? null,
                'salesperson_id' => $salespersonId,
                'salesperson_name' => $salespersonName,
                'reference_no' => $data['reference_no'] ?? null,
                'created_by_name' => $createdByName,
                'order_date' => $data['order_date'],
                'due_date' => $data['due_date'] ?? null,
                'fulfilment_mode' => $fulfilmentMode,
                'terms_of_delivery' => $data['terms_of_delivery'] ?? null,
                'caretaker_phone' => $data['caretaker_phone'] ?? null,
                'architect_name' => $data['architect_name'] ?? null,
                'architect_phone' => $data['architect_phone'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'advance_amount' => $advanceAmount,
                'balance_amount' => $balanceAmount,
                'advance_percentage' => $advancePercentage,
                'back_order' => false,
                'credit_check_status' => 'pending',
                'status' => 'pending',
                'subtotal' => $pricing['subtotal'],
                'discount_amount' => $pricing['discount'],
                'tax_amount' => $pricing['tax'],
                'round_off' => $roundOff,
                'grand_total' => $grandTotal,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($pricing['lines'] as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product']->id,
                    'uom_id' => $line['uom']->id,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unitPrice'],
                    'line_total' => $line['lineTotal'],
                ]);
            }

            $this->auditLogService->record(
                $order,
                'created',
                $actorName
            );

            return $order->load([
                'customer.customerType',
                'salesperson',
                'items.product',
                'items.uom',
            ]);
        });
    }

    public function update(
        Order $order,
        array $data,
        User $actor
    ): Order {
        return DB::transaction(function () use ($order, $data, $actor) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedOrder->status, ['converted'], true) || $lockedOrder->invoice()->exists()) {
                throw new InvalidArgumentException(
                    "Cannot edit order '{$lockedOrder->order_no}' because it has already been converted to an invoice."
                );
            }

            if ($lockedOrder->status === 'cancelled') {
                throw new InvalidArgumentException(
                    "Cannot edit order '{$lockedOrder->order_no}' because it has been cancelled."
                );
            }

            if (! in_array(
                $lockedOrder->status,
                ['draft', 'pending', 'approved'],
                true
            )) {
                throw new InvalidArgumentException(
                    'Only draft, pending, or approved orders without invoices can be edited.'
                );
            }

            $wasApproved = ($lockedOrder->status === 'approved');
            if ($wasApproved) {
                $this->releaseReservations($lockedOrder);
            }

            $customer = $this->loadCustomer($data['customer_id']);
            $items = $this->validateItems($data['items']);

            $pricing = $this->salePricingService->price(
                $customer,
                $items,
                (float) ($data['discount_amount'] ?? 0)
            );

            if (
                (float) ($data['discount_amount'] ?? 0)
                > $pricing['subtotal']
            ) {
                throw ValidationException::withMessages([
                    'discount_amount' =>
                        'Discount cannot be greater than the order subtotal.',
                ]);
            }

            $actorName = $this->auditLogService->actorName(
                $data['updated_by_name'] ?? $actor->name
            );

            $this->regionBrandPolicyService->assertItemsAllowed(
                $customer,
                $items,
                $data['region_override_reason'] ?? null
            );

            $billingAddress = null;
            if (!empty($data['billing_address_id'])) {
                $billingAddress = \App\Domains\Master\Models\PartyAddress::where('id', $data['billing_address_id'])
                    ->where('customer_id', $customer->id)
                    ->first();
                if (!$billingAddress) {
                    throw ValidationException::withMessages([
                        'billing_address_id' => 'The selected billing address does not belong to the selected customer.',
                    ]);
                }
            }

            $shippingAddress = null;
            if (!empty($data['shipping_address_id'])) {
                $shippingAddress = \App\Domains\Master\Models\PartyAddress::where('id', $data['shipping_address_id'])
                    ->where('customer_id', $customer->id)
                    ->first();
                if (!$shippingAddress) {
                    throw ValidationException::withMessages([
                        'shipping_address_id' => 'The selected delivery address does not belong to the selected customer.',
                    ]);
                }
            }

            $billingSnapshot = !empty($data['billing_address'])
                ? $data['billing_address']
                : ($billingAddress ? $billingAddress->formatSnapshot() : ($data['customer_id'] != $lockedOrder->customer_id ? $customer->address : $lockedOrder->billing_address));

            $shippingSnapshot = !empty($data['shipping_address'])
                ? $data['shipping_address']
                : ($shippingAddress ? $shippingAddress->formatSnapshot() : ($billingSnapshot ?: $lockedOrder->shipping_address));

            $totalBeforeRound = (float) ($pricing['total'] ?? ((float) $pricing['subtotal'] + (float) $pricing['tax']));
            $roundOff = GstTaxCalculationService::resolveRoundOff(
                array_merge($data, ['round_off' => $data['round_off'] ?? $pricing['round_off'] ?? null]),
                $totalBeforeRound
            );
            $grandTotal = round(max(0, $totalBeforeRound + $roundOff), 2);
            $advanceAmount = isset($data['advance_amount']) && $data['advance_amount'] !== null && $data['advance_amount'] !== ''
                ? (float) $data['advance_amount']
                : (float) ($lockedOrder->advance_amount ?? 0);

            if ($advanceAmount < 0) {
                throw ValidationException::withMessages([
                    'advance_amount' => 'Advance amount cannot be negative.',
                ]);
            }

            if ($advanceAmount > $grandTotal) {
                throw ValidationException::withMessages([
                    'advance_amount' => 'Advance amount received cannot exceed the grand total.',
                ]);
            }

            $balanceAmount = round(max(0, $grandTotal - $advanceAmount), 2);
            $advancePercentage = isset($data['advance_percentage']) && $data['advance_percentage'] !== null && $data['advance_percentage'] !== ''
                ? (float) $data['advance_percentage']
                : ($grandTotal > 0 ? round(($advanceAmount / $grandTotal) * 100, 2) : 0.0);

            $salespersonId = array_key_exists('salesperson_id', $data)
                ? (!empty($data['salesperson_id']) ? (int) $data['salesperson_id'] : null)
                : $lockedOrder->salesperson_id;
            $salespersonUser = !empty($salespersonId) ? User::find($salespersonId) : null;
            $salespersonName = $salespersonUser?->name ?? (array_key_exists('salesperson_id', $data) && empty($data['salesperson_id']) ? null : ($data['salesperson_name'] ?? $lockedOrder->salesperson_name));

            $fulfilmentMode = array_key_exists('fulfilment_mode', $data)
                ? (!empty($data['fulfilment_mode']) ? $data['fulfilment_mode'] : null)
                : $lockedOrder->fulfilment_mode;

            $createdByName = array_key_exists('created_by_name', $data)
                ? (!empty($data['created_by_name']) ? trim((string)$data['created_by_name']) : null)
                : $lockedOrder->created_by_name;

            $lockedOrder->update([
                'customer_id' => $customer->id,
                'warehouse_id' => $data['warehouse_id'] ?? $lockedOrder->warehouse_id,
                'salesperson_id' => $salespersonId,
                'salesperson_name' => $salespersonName,
                'reference_no' => array_key_exists('reference_no', $data) ? $data['reference_no'] : $lockedOrder->reference_no,
                'terms_of_delivery' => array_key_exists('terms_of_delivery', $data) ? $data['terms_of_delivery'] : $lockedOrder->terms_of_delivery,
                'caretaker_phone' => array_key_exists('caretaker_phone', $data) ? $data['caretaker_phone'] : $lockedOrder->caretaker_phone,
                'architect_name' => array_key_exists('architect_name', $data) ? $data['architect_name'] : $lockedOrder->architect_name,
                'architect_phone' => array_key_exists('architect_phone', $data) ? $data['architect_phone'] : $lockedOrder->architect_phone,
                'payment_terms' => array_key_exists('payment_terms', $data) ? $data['payment_terms'] : $lockedOrder->payment_terms,
                'advance_amount' => $advanceAmount,
                'balance_amount' => $balanceAmount,
                'advance_percentage' => $advancePercentage,
                'billing_address_id' => $billingAddress?->id ?? (isset($data['billing_address_id']) ? null : $lockedOrder->billing_address_id),
                'shipping_address_id' => $shippingAddress?->id ?? (isset($data['shipping_address_id']) ? null : $lockedOrder->shipping_address_id),
                'billing_address' => $billingSnapshot,
                'shipping_address' => $shippingSnapshot,
                'created_by_name' => $createdByName,
                'updated_by_name' => $actorName,
                'order_date' => $data['order_date'],
                'due_date' => $data['due_date'] ?? null,
                'fulfilment_mode' => $fulfilmentMode,
                'subtotal' => $pricing['subtotal'],
                'discount_amount' => $pricing['discount'],
                'tax_amount' => $pricing['tax'],
                'round_off' => $roundOff,
                'grand_total' => $grandTotal,
                'notes' => $data['notes'] ?? null,
            ]);

            $lockedOrder->items()->delete();

            foreach ($pricing['lines'] as $line) {
                OrderItem::create([
                    'order_id' => $lockedOrder->id,
                    'product_id' => $line['product']->id,
                    'uom_id' => $line['uom']->id,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unitPrice'],
                    'line_total' => $line['lineTotal'],
                ]);
            }

            if ($wasApproved && $lockedOrder->fulfilment_mode === 'warehouse') {
                $hasBackOrder = $this->reserveWarehouseStock($lockedOrder);
                $lockedOrder->update(['back_order' => $hasBackOrder]);
            }

            $this->auditLogService->record(
                $lockedOrder,
                'updated',
                $actorName
            );

            return $lockedOrder->fresh([
                'customer.customerType',
                'salesperson',
                'items.product',
                'items.uom',
            ]);
        });
    }

    public function delete(
        Order $order,
        User $actor
    ): void {
        DB::transaction(function () use ($order, $actor) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedOrder->status, ['converted'], true) || $lockedOrder->invoice()->exists()) {
                throw new InvalidArgumentException(
                    "Cannot delete order '{$lockedOrder->order_no}' because it has already been converted to an invoice. Converted orders cannot be deleted to preserve financial audit trail."
                );
            }

            $actorName = $this->auditLogService->actorName(
                $actor->name
            );

            // Release any active stock reservations so stock calculations immediately free up
            $this->releaseReservations($lockedOrder);

            // Record audit log before deleting
            $this->auditLogService->record(
                $lockedOrder,
                'deleted',
                $actorName
            );

            // Delete stock reservations for this order
            StockReservation::query()
                ->where('order_id', $lockedOrder->id)
                ->delete();

            // Delete order items
            $lockedOrder->items()->delete();

            // Delete the order itself
            $lockedOrder->delete();
        });
    }

    public function approve(
        Order $order,
        User $actor,
        array $options = [],
    ): Order {
        return DB::transaction(function () use ($order, $actor, $options) {
            $lockedOrder = Order::query()
                ->with(['items.product', 'items.uom', 'customer'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array(
                $lockedOrder->status,
                ['draft', 'pending'],
                true
            )) {
                throw new InvalidArgumentException(
                    'Only pending orders can be approved.'
                );
            }

            $credit = $this->creditCheckService->assertForOrder(
                $lockedOrder,
                $options['credit_override_reason'] ?? null
            );

            $actorName = $this->auditLogService->actorName(
                $actor->name
            );

            $hasBackOrder = false;

            if (($lockedOrder->fulfilment_mode ?? 'van') === 'warehouse') {
                $hasBackOrder = $this->reserveWarehouseStock($lockedOrder);
            }

            $lockedOrder->update([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_by_name' => $actorName,
                'approved_at' => now(),
                'credit_check_status' => $credit['status'],
                'blocked_reason' => $credit['status'] === 'overridden'
                    ? ($options['credit_override_reason'] ?? null)
                    : null,
                'back_order' => $hasBackOrder,
            ]);

            $this->auditLogService->record(
                $lockedOrder,
                'approved',
                $actorName,
                [
                    'credit_check_status' => $credit['status'],
                    'fulfilment_mode' => $lockedOrder->fulfilment_mode,
                    'back_order' => $hasBackOrder,
                ]
            );

            return $lockedOrder->fresh([
                'customer',
                'items.product',
                'items.uom',
                'reservations',
            ]);
        });
    }

    public function cancel(
        Order $order,
        User $actor
    ): Order {
        return DB::transaction(function () use ($order, $actor) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array(
                $lockedOrder->status,
                ['draft', 'pending', 'approved'],
                true
            )) {
                throw new InvalidArgumentException(
                    'This order can no longer be cancelled.'
                );
            }

            $actorName = $this->auditLogService->actorName(
                $actor->name
            );

            $this->releaseReservations($lockedOrder);

            $lockedOrder->update([
                'status' => 'cancelled',
                'cancelled_by_name' => $actorName,
            ]);

            $this->auditLogService->record(
                $lockedOrder,
                'cancelled',
                $actorName
            );

            return $lockedOrder->fresh();
        });
    }

    /**
     * @param array<int, int> $orderIds
     */
    public function bulkApprove(
        array $orderIds,
        User $actor
    ): int {
        return DB::transaction(function () use ($orderIds, $actor) {
            $orderIds = array_values(
                array_unique(
                    array_map('intval', $orderIds)
                )
            );

            $orders = Order::query()
                ->whereIn('id', $orderIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($orders->count() !== count($orderIds)) {
                throw new InvalidArgumentException(
                    'One or more selected orders no longer exist.'
                );
            }

            $count = 0;

            foreach ($orders as $order) {
                if (! in_array(
                    $order->status,
                    ['draft', 'pending'],
                    true
                )) {
                    continue;
                }

                $this->approve($order, $actor);
                $count++;
            }

            return $count;
        });
    }

    /**
     * Reserve available stock for warehouse fulfilment without inflating stock_levels.
     * Shortfall is stored as back_order_qty on the line.
     */
    protected function reserveWarehouseStock(Order $order): bool
    {
        $hasBackOrder = false;
        $order->loadMissing('items');

        foreach ($order->items as $item) {
            $stockLevel = StockLevel::query()
                ->where('product_id', $item->product_id)
                ->where('uom_id', $item->uom_id)
                ->lockForUpdate()
                ->first();

            $onHand = (float) ($stockLevel?->quantity ?? 0);

            $alreadyReserved = (float) StockReservation::query()
                ->where('product_id', $item->product_id)
                ->where('uom_id', $item->uom_id)
                ->where('status', 'active')
                ->sum('quantity');

            $available = max(0, $onHand - $alreadyReserved);
            $ordered = (float) $item->quantity;
            $reserveQty = min($ordered, $available);
            $backOrderQty = round($ordered - $reserveQty, 4);

            if ($backOrderQty > 0) {
                $hasBackOrder = true;
            }

            $item->update([
                'reserved_qty' => $reserveQty,
                'back_order_qty' => $backOrderQty,
                'delivered_qty' => 0,
            ]);

            if ($reserveQty > 0) {
                StockReservation::create([
                    'order_id' => $order->id,
                    'order_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'uom_id' => $item->uom_id,
                    'warehouse_id' => $order->warehouse_id,
                    'quantity' => $reserveQty,
                    'status' => 'active',
                    'due_date' => $order->due_date,
                    'reserved_at' => now(),
                ]);
            }
        }

        return $hasBackOrder;
    }

    public function releaseReservations(Order $order): void
    {
        StockReservation::query()
            ->where('order_id', $order->id)
            ->where('status', 'active')
            ->update([
                'status' => 'released',
                'released_at' => now(),
            ]);

        OrderItem::query()
            ->where('order_id', $order->id)
            ->update([
                'reserved_qty' => 0,
                'back_order_qty' => 0,
            ]);
    }

    protected function loadCustomer(int $customerId): Customer
    {
        $customer = Customer::query()
            ->with(['customerType', 'area'])
            ->whereKey($customerId)
            ->where('is_active', true)
            ->first();

        if (! $customer) {
            throw ValidationException::withMessages([
                'customer_id' =>
                    'The selected customer is inactive or does not exist.',
            ]);
        }

        if (
            ! $customer->customerType
            || ! $customer->customerType->is_active
        ) {
            throw ValidationException::withMessages([
                'customer_id' =>
                    'The customer does not have an active customer type.',
            ]);
        }

        return $customer;
    }

    protected function validateItems(array $items): array
    {
        $productIds = collect($items)
            ->pluck('product_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $uomIds = collect($items)
            ->pluck('uom_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $products = Product::query()
            ->with(['baseUom', 'productUoms'])
            ->whereIn('id', $productIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $uoms = Uom::query()
            ->whereIn('id', $uomIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $seen = [];

        foreach ($items as $index => $item) {
            $productId = (int) $item['product_id'];
            $uomId = (int) $item['uom_id'];

            if (! isset($products[$productId])) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" =>
                        'The selected product is inactive or does not exist.',
                ]);
            }

            if (! isset($uoms[$uomId])) {
                throw ValidationException::withMessages([
                    "items.{$index}.uom_id" =>
                        'The selected UOM is inactive or does not exist.',
                ]);
            }

            $duplicateKey = "{$productId}:{$uomId}";

            if (isset($seen[$duplicateKey])) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" =>
                        'The same product and UOM cannot appear twice in one order.',
                ]);
            }

            $seen[$duplicateKey] = true;

            $product = $products[$productId];
            $uom = $uoms[$uomId];

            $allowedUom =
                $product->base_uom_id === $uomId
                || $product->productUoms->contains(
                    fn ($productUom) =>
                        (int) $productUom->uom_id === $uomId
                );

            if (! $allowedUom) {
                throw ValidationException::withMessages([
                    "items.{$index}.uom_id" =>
                        "The selected UOM ({$uom->name}) is not configured for {$product->name}.",
                ]);
            }

            /*
            * Quantity validation
            *
            * Piece, Box and Case are count-based UOMs,
            * therefore they must use whole numbers.
            *
            * Weight/volume UOMs can use decimal quantities,
            * but only up to 4 decimal places.
            */
            $quantity = (string) ($item['quantity'] ?? '');

            if ($quantity === '' || ! is_numeric($quantity)) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" =>
                        "Please enter a valid quantity for {$product->name}.",
                ]);
            }

            $quantity = trim($quantity);

            if ((float) $quantity <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" =>
                        "Quantity for {$product->name} ({$uom->name}) must be greater than zero.",
                ]);
            }

            $isWholeUnit = in_array(
                strtoupper((string) $uom->code),
                ['PCS', 'BOX', 'CASE'],
                true
            );

            if ($isWholeUnit && floor((float) $quantity) !== (float) $quantity) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" =>
                        "{$product->name} uses {$uom->name}, so the quantity must be a whole number.",
                ]);
            }

            /*
            * Database quantities are stored to 4 decimal places.
            * Prevent values with more than 4 decimal places.
            */
            if (
                str_contains($quantity, '.')
                && strlen(rtrim(substr(strrchr($quantity, '.'), 1), '0')) > 4
            ) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" =>
                        "Quantity for {$product->name} can have a maximum of 4 decimal places.",
                ]);
            }

            if (isset($item['unit_price']) && $item['unit_price'] !== '' && $item['unit_price'] !== null) {
                if (!is_numeric($item['unit_price']) || (float) $item['unit_price'] < 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.unit_price" => "Price for {$product->name} must be a non-negative number.",
                    ]);
                }
            }
        }

        return array_map(
            static function (array $item): array {
                $quantity = round((float) $item['quantity'], 4);

                return [
                    'product_id' => (int) $item['product_id'],
                    'uom_id' => (int) $item['uom_id'],
                    'quantity' => $quantity,
                    'unit_price' => (isset($item['unit_price']) && $item['unit_price'] !== '' && $item['unit_price'] !== null && is_numeric($item['unit_price']))
                        ? round((float) $item['unit_price'], 2)
                        : null,
                ];
            },
            $items
        );
    }}