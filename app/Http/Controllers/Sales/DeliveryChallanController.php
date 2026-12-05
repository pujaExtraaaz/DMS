<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Catalog\Models\Brand;
use App\Domains\Catalog\Models\Category;
use App\Domains\Catalog\Models\SubCategory;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\PartyType;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Order\Models\Order;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Organization\Services\FinancialYearService;
use App\Domains\Purchasing\Models\ReceiptNote;
use App\Domains\Sales\Models\ChallanType;
use App\Domains\Sales\Models\DeliveryChallan;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Services\DeliveryChallanService;
use App\Http\Controllers\Controller;
use App\Support\NameCase;
use App\Support\Traits\SortableAndSearchable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class DeliveryChallanController extends Controller
{
    use SortableAndSearchable;

    public function __construct(
        protected DeliveryChallanService $deliveryChallanService,
        protected FinancialYearService $financialYearService,
    ) {}

    public function index(Request $request): View
    {
        $query = DeliveryChallan::query()
            ->with(['customer', 'supplier', 'order', 'invoice', 'warehouse', 'items'])
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('challan_type'), fn ($q) => $q->where('challan_type', $request->challan_type))
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('challan_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('challan_date', '<=', $request->date_to));

        $this->applySearch(
            $query,
            $request->input('search'),
            ['challan_no', 'vehicle_no', 'lr_no', 'status', 'notes', 'challan_type', 'purpose'],
            ['customer' => ['name'], 'supplier' => ['name'], 'order' => ['order_no'], 'invoice' => ['invoice_no']]
        );

        $allowedSorts = [
            'challan_no' => 'challan_no',
            'status' => 'status',
            'challan_date' => 'challan_date',
            'customer' => function ($q, $dir) {
                $q->leftJoin('customers', 'delivery_challans.customer_id', '=', 'customers.id')
                    ->orderBy('customers.name', $dir)
                    ->select('delivery_challans.*');
            },
        ];

        $sortData = $this->applySorting(
            $query,
            $request,
            $allowedSorts,
            defaultSort: 'challan_date',
            defaultDirection: 'desc'
        );

        return view('sales.delivery-challans.index', [
            'items' => $query->paginate(15)->withQueryString(),
            'customers' => Customer::query()->debtors()->where('is_active', true)->orderBy('name')->get(),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
            'defaultWarehouseId' => Warehouse::where('is_active', true)->where('is_default', true)->value('id')
                ?? Warehouse::where('is_active', true)->orderBy('name')->value('id'),
            'challanTypes' => ChallanType::optionsForSelect(),
            'filters' => $request->only(['search', 'customer_id', 'status', 'challan_type', 'warehouse_id', 'date_from', 'date_to']),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function create(Request $request): View
    {
        return view('sales.delivery-challans.form', [
            'item' => new DeliveryChallan([
                'challan_date' => now()->toDateString(),
                'customer_id' => $request->input('customer_id'),
                'order_id' => $request->input('order_id'),
                'invoice_id' => $request->input('invoice_id'),
                'challan_type' => $request->input('challan_type', 'demo'),
                'reference_receipt_note_id' => $request->input('reference_receipt_note_id'),
            ]),
            'customers' => Customer::query()->debtors()->where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Customer::whereIn('party_type', [Customer::PARTY_TYPE_SUNDRY_CREDITORS, 'supplier', Customer::PARTY_TYPE_BOTH])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'orders' => Order::with('customer')->orderByDesc('id')->limit(200)->get(),
            'invoices' => Invoice::with('customer')->orderByDesc('invoice_date')->limit(200)->get(),
            'receiptNotes' => ReceiptNote::query()
                ->with('supplier')
                ->whereIn('status', [
                    ReceiptNote::STATUS_RECEIVED,
                    ReceiptNote::STATUS_PARTIALLY_RETURNED,
                    ReceiptNote::STATUS_PARTIALLY_INVOICED,
                ])
                ->whereIn('receipt_type', [
                    ReceiptNote::TYPE_DEMO,
                    ReceiptNote::TYPE_SAMPLE,
                    ReceiptNote::TYPE_TEMPORARY,
                    ReceiptNote::TYPE_OTHER,
                    ReceiptNote::TYPE_PURCHASE,
                ])
                ->latest('receipt_date')
                ->limit(200)
                ->get(),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(['id', 'brand_id', 'name']),
            'subCategories' => SubCategory::where('is_active', true)->orderBy('name')->get(['id', 'category_id', 'name']),
            'products' => Product::with('baseUom')
                ->where('is_active', true)
                ->where('is_hidden', false)
                ->orderBy('name')
                ->get(['id', 'name', 'brand_id', 'category_id', 'sub_category_id', 'base_uom_id', 'image_path']),
            'uoms' => Uom::where('is_active', true)->orderBy('name')->get(),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
            'defaultWarehouseId' => Warehouse::where('is_active', true)->where('is_default', true)->value('id')
                ?? Warehouse::where('is_active', true)->orderBy('name')->value('id'),
            'challanTypes' => ChallanType::optionsForSelect(),
            'challanTypeStoreUrl' => route('delivery-challans.types.quick-store'),
            'partyTypes' => PartyType::optionsForSelect(['customer', 'distributor', 'supplier', 'other']),
            'partyTypeStoreUrl' => route('delivery-challans.party-types.quick-store'),
        ]);
    }

    public function quickStorePartyType(Request $request): JsonResponse
    {
        $result = PartyType::quickCreate((string) $request->input('name', ''));

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'item' => $result['item'] ?? null,
            'errors' => $result['errors'] ?? null,
        ], $result['status']);
    }

    public function quickStoreType(Request $request): JsonResponse
    {
        $rawName = trim((string) $request->input('name', ''));
        $name = NameCase::format($rawName) ?? '';

        if ($name === '') {
            return response()->json([
                'success' => false,
                'message' => 'Challan type name is required.',
                'errors' => ['name' => ['Challan type name is required.']],
            ], 422);
        }

        if (mb_strlen($name) > 150) {
            return response()->json([
                'success' => false,
                'message' => 'Challan type name cannot exceed 150 characters.',
                'errors' => ['name' => ['Challan type name cannot exceed 150 characters.']],
            ], 422);
        }

        $existing = ChallanType::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing) {
            if (! $existing->is_active) {
                $existing->is_active = true;
                $existing->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Challan type already exists.',
                'item' => ['code' => $existing->code, 'name' => $existing->name],
            ]);
        }

        $type = ChallanType::create([
            'code' => ChallanType::makeCodeFromName($name),
            'name' => $name,
            'is_system' => false,
            'is_active' => true,
            'sort_order' => 100,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Challan type created.',
            'item' => ['code' => $type->code, 'name' => $type->name],
        ], 201);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'challan_type' => ['nullable', 'string', 'max:60', Rule::in(ChallanType::allowedCodes())],
            'party_type' => ['nullable', 'string', 'max:60', Rule::in(PartyType::allowedCodes())],
            'purpose' => 'nullable|string|max:2000',
            'expected_return_date' => 'nullable|date',
            'customer_id' => 'nullable|exists:customers,id',
            'supplier_id' => 'nullable|exists:customers,id',
            'order_id' => 'nullable|exists:orders,id',
            'invoice_id' => 'nullable|exists:invoices,id',
            'reference_receipt_note_id' => 'nullable|exists:receipt_notes,id',
            'reference_ticket' => 'nullable|string|max:100',
            'warehouse_id' => 'required|exists:warehouses,id',
            'challan_date' => 'required|date',
            'vehicle_no' => 'nullable|string|max:40',
            'transporter_name' => 'nullable|string|max:255',
            'lr_no' => 'nullable|string|max:60',
            'shipping_address' => 'nullable|string',
            'notes' => 'nullable|string',
            'issued_by' => 'nullable|string|max:150',
            'acknowledged_by' => 'nullable|string|max:150',
            'contact_person' => 'nullable|string|max:150',
            'contact_mobile' => 'nullable|string|max:40',
            'dispatch_immediately' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.uom_id' => 'nullable|exists:uoms,id',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.description' => 'nullable|string',
            'items.*.serials' => 'nullable',
            'items.*.serial_numbers' => 'nullable',
            'items.*.condition' => 'nullable|in:good,damaged,incomplete',
            'items.*.line_remarks' => 'nullable|string|max:255',
            'items.*.receipt_note_item_id' => 'nullable|exists:receipt_note_items,id',
        ]);

        $partyId = $validated['customer_id'] ?? $validated['supplier_id'] ?? null;
        if ($partyId) {
            $validated['company_id'] = Customer::query()->whereKey($partyId)->value('company_id');
            $validated['branch_id'] = Customer::query()->whereKey($partyId)->value('branch_id');
        }
        $validated['dispatch_immediately'] = $request->boolean('dispatch_immediately', true);

        try {
            $challan = $this->deliveryChallanService->create($validated, $request->user());
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $msg = $challan->isDispatched()
            ? "Delivery challan {$challan->challan_no} created and issued. Stock decreased."
            : "Delivery challan {$challan->challan_no} saved as draft.";

        return redirect()->route('delivery-challans.show', $challan)->with('success', $msg);
    }

    public function show(DeliveryChallan $deliveryChallan): View
    {
        $deliveryChallan->load([
            'customer',
            'supplier',
            'order',
            'invoice',
            'warehouse',
            'referenceReceiptNote',
            'customerReturnReceipts',
            'items.product',
            'items.uom',
            'creator',
            'inventoryMovements',
        ]);

        return view('sales.delivery-challans.show', ['item' => $deliveryChallan]);
    }

    public function dispatchChallan(DeliveryChallan $deliveryChallan): RedirectResponse
    {
        try {
            $this->deliveryChallanService->dispatch($deliveryChallan, request()->user());
        } catch (InvalidArgumentException|ValidationException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Delivery challan dispatched / issued. Stock updated.');
    }

    public function deliver(DeliveryChallan $deliveryChallan): RedirectResponse
    {
        try {
            $this->deliveryChallanService->markDelivered($deliveryChallan, request()->user());
        } catch (InvalidArgumentException|ValidationException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Delivery challan marked delivered.');
    }

    public function cancel(DeliveryChallan $deliveryChallan): RedirectResponse
    {
        try {
            $this->deliveryChallanService->cancel($deliveryChallan, request()->user());
        } catch (InvalidArgumentException|ValidationException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Delivery challan cancelled.');
    }
}
