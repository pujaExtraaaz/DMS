<?php

namespace App\Http\Controllers\Purchasing;

use App\Domains\Catalog\Models\Brand;
use App\Domains\Catalog\Models\Category;
use App\Domains\Catalog\Models\SubCategory;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Purchasing\Models\PurchaseOrder;
use App\Domains\Purchasing\Services\PurchaseOrderService;
use App\Domains\Organization\Services\FinancialYearService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Support\AuditLogService;
use App\Support\DocumentExporter;
use App\Support\DocumentNumberService;
use App\Support\Traits\SortableAndSearchable;
use Symfony\Component\HttpFoundation\Response;

class PurchaseOrderController extends Controller
{
    use SortableAndSearchable;

    public function __construct(
        protected PurchaseOrderService $purchaseOrderService,
        protected FinancialYearService $financialYearService,
        protected AuditLogService $auditLogService,
        protected DocumentNumberService $documentNumberService,
    ) {}

    public function index(Request $request): View|Response
    {
        $brandId = $request->filled('brand_id') ? (int) $request->input('brand_id') : null;
        $pendingDelivery = $request->boolean('pending_delivery');

        $query = PurchaseOrder::query()
            ->with(['supplier', 'warehouse', 'creator', 'items.product.brand'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->supplier_id))
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('po_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('po_date', '<=', $request->date_to))
            ->when($brandId, function ($q) use ($brandId) {
                $q->whereHas('items.product', fn ($pq) => $pq->where('brand_id', $brandId));
            })
            ->when($pendingDelivery, function ($q) use ($brandId) {
                $q->whereNotIn('status', ['cancelled', 'closed', 'draft'])
                    ->whereHas('items', function ($iq) use ($brandId) {
                        $iq->whereColumn('received_qty', '<', 'quantity');
                        if ($brandId) {
                            $iq->whereHas('product', fn ($pq) => $pq->where('brand_id', $brandId));
                        }
                    });
            });

        $itemQtyConstraint = function ($iq) use ($brandId) {
            if ($brandId) {
                $iq->whereHas('product', fn ($pq) => $pq->where('brand_id', $brandId));
            }
        };

        $query->withSum(['items as filtered_ordered_qty' => $itemQtyConstraint], 'quantity')
            ->withSum(['items as filtered_received_qty' => $itemQtyConstraint], 'received_qty');

        $this->applySearch(
            $query,
            $request->input('search'),
            ['po_no', 'notes'],
            [
                'supplier' => ['name', 'code'],
            ]
        );

        $allowedSorts = [
            'po_no' => 'po_no',
            'po_date' => 'po_date',
            'status' => 'status',
            'grand_total' => 'grand_total',
            'created_at' => 'created_at',
            'supplier' => function ($q, $dir) {
                $q->join('customers', 'purchase_orders.supplier_id', '=', 'customers.id')
                  ->orderBy('customers.name', $dir)
                  ->select('purchase_orders.*');
            },
        ];

        $sortData = $this->applySorting(
            $query,
            $request,
            $allowedSorts,
            defaultSort: 'po_date',
            defaultDirection: 'desc'
        );

        if ($request->filled('export')) {
            $exportFormat = strtolower($request->string('export')->toString());
            if (in_array($exportFormat, ['csv', 'excel', 'xlsx', 'pdf'], true)) {
                if ($request->filled('ids')) {
                    $ids = collect((array) $request->input('ids'))
                        ->map(fn ($id) => (int) $id)
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();
                    if ($ids !== []) {
                        $query->whereIn('purchase_orders.id', $ids);
                    }
                }

                $orders = $query
                    ->with([
                        'supplier',
                        'warehouse',
                        'company',
                        'branch',
                        'creator',
                        'companyDeliveryAddress',
                        'items.product.brand',
                        'items.product.category',
                        'items.product.subCategory',
                        'items.uom',
                    ])
                    ->get();

                return DocumentExporter::exportPurchaseOrdersListing($orders, $exportFormat, detailed: true);
            }
        }

        $orders = $query->paginate(15)->withQueryString();
        $orders->setCollection(
            $orders->getCollection()->map(fn ($order) => $this->purchaseOrderService->healMissingRoundOff($order))
        );

        return view('purchasing.orders.index', [
            'orders' => $orders,
            'suppliers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(),
            'search' => $request->string('search'),
            'status' => $request->string('status'),
            'supplierId' => $request->input('supplier_id'),
            'warehouseId' => $request->input('warehouse_id'),
            'brandId' => $brandId,
            'pendingDelivery' => $pendingDelivery,
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function create(Request $request): View
    {
        return view('purchasing.orders.create', $this->formData($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:customers,id',
            'billing_address_id' => 'nullable|exists:party_addresses,id',
            'shipping_address_id' => 'nullable|exists:party_addresses,id',
            'company_delivery_address_id' => 'nullable|exists:company_delivery_addresses,id',
            'billing_address' => 'nullable|string',
            'shipping_address' => 'nullable|string',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'po_date' => 'required|date',
            'po_no' => 'nullable|string|max:60',
            'expected_date' => 'nullable|date',
            'credit_days' => 'nullable|integer|min:0',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'submit_for_approval' => 'nullable|boolean',
            'is_freight_applicable' => 'nullable|boolean',
            'freight_mode' => 'nullable|in:amount,percent',
            'freight_percent' => 'nullable|numeric|min:0|max:100',
            'freight_amount' => 'nullable|numeric|min:0',
            'freight_tax_rate' => 'nullable|numeric|min:0|max:100',
            'freight_tax_amount' => 'nullable|numeric|min:0',
            'freight_total' => 'nullable|numeric|min:0',
            'freight_notes' => 'nullable|string|max:1000',
            'round_off' => 'nullable|numeric|between:-500,500',
            'items' => 'required|array|min:1',
            'items.*.brand_id' => 'nullable|exists:brands,id',
            'items.*.category_id' => 'nullable|exists:categories,id',
            'items.*.sub_category_id' => 'nullable|exists:sub_categories,id',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.uom_id' => 'required|exists:uoms,id',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.mrp' => 'nullable|numeric|min:0',
            'items.*.price_inclusive_tax' => 'nullable|numeric|min:0',
            'items.*.purchase_price_inclusive' => 'nullable|numeric|min:0',
            'items.*.purchase_discount_percent' => 'nullable|numeric',
            'items.*.tax_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.cgst_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.sgst_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.igst_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.weight' => 'nullable|numeric|min:0',
            'items.*.batch_no' => 'nullable|string|max:60',
            'items.*.batch_name' => 'nullable|string|max:60',
            'items.*.serial_no' => 'nullable|string|max:100',
            'is_inter_state' => 'nullable|boolean',
        ]);

        $productIds = collect($validated['items'])->pluck('product_id')->filter()->unique();
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        foreach ($validated['items'] as $index => $item) {
            if (!empty($item['brand_id'])) {
                $product = $products->get($item['product_id']);
                if (!$product || (string) $product->brand_id !== (string) $item['brand_id']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "items.{$index}.product_id" => "The selected product does not belong to the selected brand.",
                    ]);
                }
            }
        }

        foreach ($validated['items'] as &$item) {
            if (isset($item['batch_name']) && !isset($item['batch_no'])) {
                $item['batch_no'] = $item['batch_name'];
            }
        }
        unset($item);

        $this->financialYearService->assertOpen($validated['po_date']);

        $validated['submit_for_approval'] = $request->boolean('submit_for_approval');
        $validated['is_freight_applicable'] = $request->boolean('is_freight_applicable');
        $validated['is_inter_state'] = $request->boolean('is_inter_state');

        $order = $this->purchaseOrderService->create($validated, $request->user());

        return $this->flashSuccess('Purchase order created.', 'purchasing.orders.show', ['order' => $order]);
    }

    public function show(PurchaseOrder $order): View
    {
        $order->load(['items.product', 'items.uom', 'supplier', 'warehouse', 'creator', 'approver', 'inwards']);
        $order = $this->purchaseOrderService->healMissingRoundOff($order);

        return view('purchasing.orders.show', compact('order'));
    }

    public function edit(Request $request, PurchaseOrder $order): View|RedirectResponse
    {
        $user = $request->user();
        if ($user && ! $user->hasRole('super-admin') && ! $user->hasAnyPermission(['purchase-orders.edit', 'purchase-orders.manage', 'purchases.edit', 'purchases.manage'])) {
            abort(403, 'You do not have permission to edit purchase orders.');
        }

        if ($user && ! $user->hasRole('super-admin')) {
            if ($user->company_id && $order->company_id && (int) $order->company_id !== (int) $user->company_id) {
                abort(403, 'Unauthorized access for this company.');
            }
            $allowedBranchIds = method_exists($user, 'allowedBranchIds') ? $user->allowedBranchIds() : [];
            if (! empty($allowedBranchIds) && $order->branch_id && ! in_array($order->branch_id, $allowedBranchIds)) {
                abort(403, 'Unauthorized access for this branch.');
            }
        }

        if (! $order->isEditable()) {
            return $this->flashError(
                "Purchase order {$order->po_no} cannot be edited because it is in '" . str_replace('_', ' ', $order->status) . "' status or has dependent records.",
                'purchasing.orders.show',
                ['order' => $order]
            );
        }

        $data = $this->formData($request);
        $data['order'] = $order->load(['items.product', 'items.uom', 'supplier']);

        return view('purchasing.orders.edit', $data);
    }

    public function update(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $user = $request->user();
        if ($user && ! $user->hasRole('super-admin') && ! $user->hasAnyPermission(['purchase-orders.edit', 'purchase-orders.manage', 'purchases.edit', 'purchases.manage'])) {
            abort(403, 'You do not have permission to edit purchase orders.');
        }

        if ($user && ! $user->hasRole('super-admin')) {
            if ($user->company_id && $order->company_id && (int) $order->company_id !== (int) $user->company_id) {
                abort(403, 'Unauthorized access for this company.');
            }
            $allowedBranchIds = method_exists($user, 'allowedBranchIds') ? $user->allowedBranchIds() : [];
            if (! empty($allowedBranchIds) && $order->branch_id && ! in_array($order->branch_id, $allowedBranchIds)) {
                abort(403, 'Unauthorized access for this branch.');
            }
        }

        if (! $order->isEditable()) {
            return $this->flashError(
                "Purchase order {$order->po_no} cannot be edited in its current status.",
                'purchasing.orders.show',
                ['order' => $order]
            );
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:customers,id',
            'billing_address_id' => 'nullable|exists:party_addresses,id',
            'shipping_address_id' => 'nullable|exists:party_addresses,id',
            'company_delivery_address_id' => 'nullable|exists:company_delivery_addresses,id',
            'billing_address' => 'nullable|string',
            'shipping_address' => 'nullable|string',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'po_date' => 'required|date',
            'expected_date' => 'nullable|date',
            'credit_days' => 'nullable|integer|min:0',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'submit_for_approval' => 'nullable|boolean',
            'is_freight_applicable' => 'nullable|boolean',
            'freight_mode' => 'nullable|in:amount,percent',
            'freight_percent' => 'nullable|numeric|min:0|max:100',
            'freight_amount' => 'nullable|numeric|min:0',
            'freight_tax_rate' => 'nullable|numeric|min:0|max:100',
            'freight_tax_amount' => 'nullable|numeric|min:0',
            'freight_total' => 'nullable|numeric|min:0',
            'freight_notes' => 'nullable|string|max:1000',
            'round_off' => 'nullable|numeric|between:-500,500',
            'items' => 'required|array|min:1',
            'items.*.brand_id' => 'nullable|exists:brands,id',
            'items.*.category_id' => 'nullable|exists:categories,id',
            'items.*.sub_category_id' => 'nullable|exists:sub_categories,id',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.uom_id' => 'required|exists:uoms,id',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.mrp' => 'nullable|numeric|min:0',
            'items.*.price_inclusive_tax' => 'nullable|numeric|min:0',
            'items.*.purchase_price_inclusive' => 'nullable|numeric|min:0',
            'items.*.purchase_discount_percent' => 'nullable|numeric',
            'items.*.tax_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.cgst_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.sgst_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.igst_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.weight' => 'nullable|numeric|min:0',
            'items.*.batch_no' => 'nullable|string|max:60',
            'items.*.batch_name' => 'nullable|string|max:60',
            'items.*.serial_no' => 'nullable|string|max:100',
            'is_inter_state' => 'nullable|boolean',
        ]);

        $productIds = collect($validated['items'])->pluck('product_id')->filter()->unique();
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        foreach ($validated['items'] as $index => $item) {
            if (!empty($item['brand_id'])) {
                $product = $products->get($item['product_id']);
                if (!$product || (string) $product->brand_id !== (string) $item['brand_id']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "items.{$index}.product_id" => "The selected product does not belong to the selected brand.",
                    ]);
                }
            }
        }

        foreach ($validated['items'] as &$item) {
            if (isset($item['batch_name']) && !isset($item['batch_no'])) {
                $item['batch_no'] = $item['batch_name'];
            }
        }
        unset($item);

        $this->financialYearService->assertOpen($validated['po_date']);

        $validated['submit_for_approval'] = $request->boolean('submit_for_approval');
        $validated['is_freight_applicable'] = $request->boolean('is_freight_applicable');
        $validated['is_inter_state'] = $request->boolean('is_inter_state');

        try {
            $updatedOrder = $this->purchaseOrderService->update($order, $validated, $request->user());
            $this->auditLogService->record($updatedOrder, 'updated');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return $this->flashError($e->getMessage(), 'purchasing.orders.edit', ['order' => $order]);
        }

        return $this->flashSuccess('Purchase order updated.', 'purchasing.orders.show', ['order' => $updatedOrder]);
    }

    public function destroy(Request $request, PurchaseOrder $order): Response|RedirectResponse
    {
        $user = $request->user();
        if ($user && ! $user->hasRole('super-admin') && ! $user->hasAnyPermission(['purchase-orders.manage', 'purchases.manage', 'purchase-orders.edit', 'purchases.edit'])) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to delete purchase orders.',
                ], 403);
            }
            abort(403, 'You do not have permission to delete purchase orders.');
        }

        if ($user && ! $user->hasRole('super-admin')) {
            if ($user->company_id && $order->company_id && (int) $order->company_id !== (int) $user->company_id) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized action for this company.',
                    ], 403);
                }
                abort(403, 'Unauthorized action for this company.');
            }
            $allowedBranchIds = method_exists($user, 'allowedBranchIds') ? $user->allowedBranchIds() : [];
            if (! empty($allowedBranchIds) && $order->branch_id && ! in_array($order->branch_id, $allowedBranchIds)) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized action for this branch.',
                    ], 403);
                }
                abort(403, 'Unauthorized action for this branch.');
            }
        }

        $blockReason = $order->getDeleteBlockReason();
        if ($blockReason) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $blockReason,
                ], 422);
            }
            return $this->flashError($blockReason, 'purchasing.orders.index');
        }

        $poNo = $order->po_no;

        try {
            $this->purchaseOrderService->delete($order, $request->user());
            $this->auditLogService->record($order, 'deleted');

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => "Purchase order {$poNo} deleted successfully.",
                ]);
            }

            return $this->flashSuccess("Purchase order {$poNo} deleted successfully.", 'purchasing.orders.index');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Failed to delete purchase order #{$order->id}: " . $e->getMessage());

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Failed to delete purchase order.',
                ], 422);
            }

            return $this->flashError($e->getMessage() ?: 'Failed to delete purchase order.', 'purchasing.orders.index');
        }
    }

    public function updateNotes(Request $request, PurchaseOrder $order): JsonResponse
    {
        $data = $request->validate([
            'notes' => 'nullable|string|max:5000',
        ]);

        $order->update([
            'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
        ]);

        return response()->json([
            'ok' => true,
            'notes' => $order->notes,
        ]);
    }

    public function preview(PurchaseOrder $order): View
    {
        $order->load([
            'items.product.brand',
            'items.uom',
            'supplier.contacts',
            'warehouse.branch',
            'warehouse.company',
            'branch.company',
            'company',
            'creator',
            'approver',
        ]);
        $order = $this->purchaseOrderService->healMissingRoundOff($order);
        $company = $order->company ?? \App\Domains\Organization\Models\Company::resolveCurrent() ?? \App\Domains\Organization\Models\Company::query()->first();

        $consignee = $order->resolveConsigneeDetails($company);
        $supplierDetails = $order->resolveSupplierDetails();

        return view('purchasing.orders.preview', [
            'order' => $order,
            'company' => $company,
            'consignee' => $consignee,
            'supplierDetails' => $supplierDetails,
        ]);
    }

    public function export(PurchaseOrder $order, string $format): Response
    {
        $format = strtolower($format);
        abort_unless(in_array($format, ['pdf', 'xlsx', 'excel', 'csv'], true), 404);

        return DocumentExporter::exportPurchaseOrder($order, $format);
    }

    public function approve(PurchaseOrder $order): RedirectResponse
    {
        try {
            $this->purchaseOrderService->approve($order, request()->user());
        } catch (\Throwable $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Purchase order approved.');
    }

    public function submit(PurchaseOrder $order): RedirectResponse
    {
        try {
            $this->purchaseOrderService->submitForApproval($order, request()->user());
        } catch (\Throwable $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Purchase order submitted for approval.');
    }

    public function cancel(PurchaseOrder $order): RedirectResponse
    {
        try {
            $this->purchaseOrderService->cancel($order);
        } catch (\Throwable $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Purchase order cancelled.');
    }

    public function receiveForm(PurchaseOrder $order): View|RedirectResponse
    {
        // Prefer invoice material receipt when a purchase invoice already exists to avoid double stock posts.
        if ($order->invoices()->where('status', '!=', 'cancelled')->exists()) {
            return $this->flashError(
                'This purchase order already has purchase invoice(s). Receive material from the invoice instead to avoid double stock posting.',
                'purchasing.orders.show',
                ['order' => $order]
            );
        }

        if (! $order->isReceivable()) {
            return $this->flashError('This purchase order cannot be received.', 'purchasing.orders.show', ['order' => $order]);
        }

        $order->load(['items.product', 'items.uom', 'supplier']);

        return view('purchasing.orders.receive', [
            'order' => $order,
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function receive(Request $request, PurchaseOrder $order): RedirectResponse
    {
        if ($order->invoices()->where('status', '!=', 'cancelled')->exists()) {
            return $this->flashError(
                'This purchase order already has purchase invoice(s). Receive material from the invoice instead to avoid double stock posting.',
                'purchasing.orders.show',
                ['order' => $order]
            );
        }

        $validated = $request->validate([
            'inward_date' => 'required|date',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'supplier_challan_no' => 'nullable|string|max:60',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|exists:purchase_order_items,id',
            'items.*.received_qty' => 'nullable|numeric|min:0',
            'items.*.accepted_qty' => 'nullable|numeric|min:0',
            'items.*.rejected_qty' => 'nullable|numeric|min:0',
            'items.*.batch_no' => 'nullable|string|max:60',
            'items.*.expiry_date' => 'nullable|date',
            'items.*.serials' => 'nullable|string',
        ]);

        foreach ($validated['items'] as $i => $item) {
            if (! empty($item['serials'])) {
                $validated['items'][$i]['serials'] = preg_split('/[\s,;]+/', $item['serials'], -1, PREG_SPLIT_NO_EMPTY) ?: [];
            }
        }

        $this->financialYearService->assertOpen($validated['inward_date']);

        try {
            $inward = $this->purchaseOrderService->receive($order, $validated, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Goods received.', 'purchasing.orders.show', ['order' => $order]);
    }

    protected function formData(?Request $request = null): array
    {
        $request ??= request();
        $companyId = auth()->user()?->company_id;
        $poSeries = $this->documentNumberService->resolveSeries('PO', $companyId);
        $nextPoNumber = $poSeries && $poSeries->isAutomatic()
            ? $this->documentNumberService->peekFromSeries($poSeries)
            : null;

        $products = Product::where('is_active', true)->where('is_hidden', false)->orderBy('name')->get();

        $newProduct = null;
        if ($request->filled('new_product_id')) {
            $candidate = Product::query()
                ->where('is_active', true)
                ->find($request->input('new_product_id'));
            if ($candidate) {
                $newProduct = $candidate;
                if (! $products->contains('id', $candidate->id)) {
                    $products->prepend($candidate);
                }
            }
        }

        return [
            'suppliers' => Customer::query()
                ->where('is_active', true)
                ->whereIn('party_type', [Customer::PARTY_TYPE_SUNDRY_CREDITORS, 'supplier', Customer::PARTY_TYPE_BOTH])
                ->orderBy('name')
                ->get(),
            'warehouses' => Warehouse::where('is_active', true)->with(['branch', 'company'])->orderBy('name')->get(),
            'branches' => Branch::query()
                ->where('is_active', true)
                ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(['id', 'company_id', 'name', 'is_default']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(['id', 'brand_id', 'name']),
            'subCategories' => SubCategory::where('is_active', true)->orderBy('name')->get(['id', 'category_id', 'name']),
            'products' => $products,
            'newProduct' => $newProduct,
            'uoms' => Uom::where('is_active', true)->orderBy('name')->get(),
            'poNumberSeries' => $poSeries,
            'nextPoNumber' => $nextPoNumber,
        ];
    }
}