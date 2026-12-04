<?php

namespace App\Http\Controllers\Order;
use App\Domains\Order\Services\OrderService;
use App\Support\DocumentExporter;
use App\Support\ReportExporter;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\Response;
use App\Domains\Master\Models\Area;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Master\Services\GstTaxCalculationService;
use App\Domains\Master\Services\PriceMasterService;
use App\Domains\Master\Services\SalePricingService;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Order\Services\OrderConversionService;
use App\Domains\Organization\Services\FinancialYearService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected PriceMasterService $priceMasterService,
        protected SalePricingService $salePricingService,
        protected OrderConversionService $orderConversionService,
        protected AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $sorts = [
            'order_no',
            'order_date',
            'status',
            'grand_total',
            'created_at',
            'customer',
        ];

        $sort = in_array(
            $request->input('sort'),
            $sorts,
            true
        )
            ? $request->input('sort')
            : 'order_date';

        $direction = $request->input('direction') === 'asc'
            ? 'asc'
            : 'desc';

        $statusCounts = Order::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $searchTerm = trim((string) ($request->input('search') ?: $request->input('q')));

        $orders = Order::query()
            ->with([
                'customer.area',
                'customer.route',
                'salesperson',
            ])
            ->when(
                $searchTerm !== '',
                function ($query) use ($searchTerm) {
                    $query->where(function ($q) use ($searchTerm) {
                        $q->where('order_no', 'like', "%{$searchTerm}%")
                            ->orWhereHas('customer', function ($customerQuery) use ($searchTerm) {
                                $customerQuery
                                    ->where('name', 'like', "%{$searchTerm}%")
                                    ->orWhere('code', 'like', "%{$searchTerm}%")
                                    ->orWhere('phone', 'like', "%{$searchTerm}%");
                            });
                    });
                }
            )
            ->when(
                $request->filled('customer_id'),
                fn ($q) => $q->where(
                    'customer_id',
                    $request->input('customer_id')
                )
            )
            ->when(
                $request->filled('salesperson_id'),
                fn ($q) => $q->where(
                    'salesperson_id',
                    $request->input('salesperson_id')
                )
            )
            ->when(
                $request->filled('status'),
                fn ($q) => $q->where(
                    'status',
                    $request->input('status')
                )
            )
            ->when(
                $request->filled('area_id'),
                fn ($q) => $q->whereHas(
                    'customer',
                    fn ($customerQuery) => $customerQuery->where(
                        'area_id',
                        $request->input('area_id')
                    )
                )
            )
            ->when(
                $request->filled('date_from'),
                fn ($q) => $q->whereDate(
                    'order_date',
                    '>=',
                    $request->input('date_from')
                )
            )
            ->when(
                $request->filled('date_to'),
                fn ($q) => $q->whereDate(
                    'order_date',
                    '<=',
                    $request->input('date_to')
                )
            );

        if ($sort === 'customer') {
            $orders->join('customers', 'orders.customer_id', '=', 'customers.id')
                   ->orderBy('customers.name', $direction)
                   ->select('orders.*');
        } else {
            $orders->orderBy($sort, $direction);
        }

        $orders = $orders->orderByDesc('orders.id')
            ->paginate(15)
            ->withQueryString();
        $orders->setCollection(
            $orders->getCollection()->map(fn (Order $order) => $this->healMissingOrderRoundOff($order))
        );

        return view('orders.index', [
            'orders' => $orders,
            'statusCounts' => $statusCounts,

            'customers' => Customer::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),

            'salespersons' => User::whereHas('roles', fn ($q) => $q->whereIn('name', [
                'salesperson',
                'sales-manager',
            ]))
                ->orderBy('name')
                ->get(),

            'areas' => Area::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),

            'statuses' => [
                'draft',
                'pending',
                'approved',
                'converted',
                'cancelled',
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $selectedCustomer = null;

        if ($request->filled('customer_id')) {
            $selectedCustomer = Customer::query()
                ->with('customerType')
                ->where('is_active', true)
                ->find($request->input('customer_id'));
        }

        $oldItems = collect(old('items', []));
        $oldProductImages = $oldItems->pluck('product_id')->filter()->isNotEmpty()
            ? Product::query()->whereIn('id', $oldItems->pluck('product_id')->filter()->unique())->get()->keyBy('id')
            : collect();

        $initialItems = $oldItems
            ->map(function (array $item) use ($oldProductImages) {
                $pid = $item['product_id'] ?? null;
                return [
                    'product_id' => $pid,
                    'product_name' => $item['product_name'] ?? null,
                    'product_sku' => $item['product_sku'] ?? null,
                    'image_url' => $pid ? $oldProductImages->get($pid)?->image_url : null,
                    'uom_id' => $item['uom_id'] ?? null,
                    'quantity' => $item['quantity'] ?? 1,
                    'unit_price' => $item['unit_price'] ?? null,
                    'tax_rate' => $item['tax_rate'] ?? 0,
                ];
            })
            ->values()
            ->all();

        $newProduct = null;
        if ($request->filled('new_product_id')) {
            $newProduct = Product::query()
                ->with(['baseUom', 'productUoms.uom', 'alternateUom'])
                ->where('is_active', true)
                ->find($request->input('new_product_id'));
        }

        return view('orders.create', [
            'selectedCustomer' => $selectedCustomer,
            'initialItems' => $initialItems,
            'newProduct' => $newProduct ? [
                'id' => $newProduct->id,
                'name' => $newProduct->name,
                'sku' => $newProduct->sku,
                'base_uom_name' => $newProduct->baseUom?->name,
            ] : null,
            'targetRow' => $request->input('target_row'),

            'customers' => Customer::query()
                ->with('customerType')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),

            'salespersons' => $this->getSalespersons(),

            'products' => Product::query()
                ->with('baseUom')
                ->where('is_active', true)
                ->where('is_hidden', false)
                ->orderBy('name')
                ->get(),

            'uoms' => Uom::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $term = trim($validated['q'] ?? '');

        $query = Customer::query()
            ->with('customerType')
            ->where('is_active', true);

        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        $customers = $query
            ->orderBy('name')
            ->orderBy('id')
            ->limit(150)
            ->get([
                'id',
                'code',
                'name',
                'phone',
                'credit_days',
                'customer_type_id',
            ])
            ->unique(fn (Customer $customer) => mb_strtolower(trim((string) $customer->name)))
            ->take(100)
            ->values();

        return response()->json(
            $customers->map(fn (Customer $customer) => [
                'id' => (string) $customer->id,
                'code' => $customer->code,
                'name' => $customer->name,
                'phone' => filled($customer->phone) ? trim((string) $customer->phone) : '',
                'credit_days' => (int) ($customer->credit_days ?? 0),
                'customer_type_id' => $customer->customer_type_id,
                'customer_type_name' => $customer->customerType?->name,
                'label' => trim(
                    $customer->name .
                    (filled($customer->phone) ? ' - ' . trim((string) $customer->phone) : '')
                ),
            ])->values()
        );
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $term = trim($validated['q'] ?? '');

        $user = auth()->user();
        $canIncludeHidden = $user && (
            $user->hasAnyRole(['super-admin', 'owner', 'client-admin'])
            || $user->can('products.view-hidden')
            || $user->can('products.manage')
        );

        $query = Product::query()
            ->with('baseUom')
            ->where('is_active', true);

        if (! $request->boolean('include_hidden') || ! $canIncludeHidden) {
            $query->where('is_hidden', false);
        }

        if ($term !== '') {
            $query->where(function ($query) use ($term) {
                $query
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('hsn_code', 'like', "%{$term}%");
            });
        }

        $products = $query
            ->orderBy('name')
            ->limit(100)
            ->get([
                'id',
                'name',
                'sku',
                'hsn_code',
                'base_uom_id',
                'selling_price',
                'tax_rate',
                'image_path',
            ]);

        return response()->json(
            $products->map(fn (Product $product) => [
                'id' => (string) $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'hsn_code' => $product->hsn_code,
                'base_uom_id' => (string) $product->base_uom_id,
                'base_uom_name' => $product->baseUom?->name,
                'base_uom_code' => $product->baseUom?->code,
                'selling_price' => $product->selling_price,
                'tax_rate' => (float) ($product->tax_rate ?? 0),
                'image_url' => $product->image_url,
                'label' => trim(
                    $product->name .
                    ($product->sku ? " ({$product->sku})" : '')
                ),
            ])->values()
        );
    }

    public function searchUoms(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],
        ]);

        $product = Product::query()
            ->where('is_active', true)
            ->with(['baseUom', 'alternateUom', 'productUoms.uom'])
            ->findOrFail($validated['product_id']);

        $productUomById = $product->productUoms->keyBy(fn ($pu) => (string) $pu->uom_id);

        $uoms = $product->getAllowedUoms()
            ->map(function (array $allowed) use ($product, $productUomById) {
                $productUom = $productUomById->get((string) $allowed['id']);

                return [
                    'id' => (string) $allowed['id'],
                    'name' => $allowed['name'],
                    'code' => $allowed['code'],
                    'conversion_factor' => (float) ($productUom?->conversion_factor ?? 1),
                    'is_base' => (bool) ($allowed['is_base'] ?? false),
                    'selling_price' => $productUom?->selling_price ?? $product->selling_price,
                    'purchase_price' => $productUom?->purchase_price ?? $product->purchase_price,
                    'label' => ($allowed['name'] ?: $allowed['code']).' ('.$allowed['code'].')',
                ];
            })
            ->values();

        return response()->json($uoms);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->has('terms_of_delivery') && is_string($request->input('terms_of_delivery'))) {
            $normalizedTerms = strtolower(str_replace(' ', '_', trim($request->input('terms_of_delivery'))));
            if (in_array($normalizedTerms, ['freight_inclusive', 'freight_exclusive'], true)) {
                $request->merge(['terms_of_delivery' => $normalizedTerms]);
            }
        }

        $validated = $request->validate([
            'customer_id' => [
                'required',
                'exists:customers,id',
            ],

            'billing_address_id' => [
                'nullable',
                'exists:party_addresses,id',
            ],

            'shipping_address_id' => [
                'nullable',
                'exists:party_addresses,id',
            ],

            'billing_address' => [
                'nullable',
                'string',
            ],

            'shipping_address' => [
                'nullable',
                'string',
            ],

            'salesperson_id' => [
                'nullable',
                'exists:users,id',
            ],

            'reference_no' => [
                'nullable',
                'string',
                'max:100',
            ],

            'terms_of_delivery' => [
                'nullable',
                'string',
                'in:freight_inclusive,freight_exclusive',
            ],

            'caretaker_phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s()]{7,20}$/',
            ],

            'architect_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'architect_phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s()]{7,20}$/',
            ],

            'payment_terms' => [
                'nullable',
                'string',
            ],

            'advance_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'advance_percentage' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'order_date' => [
                'required',
                'date',
            ],

            'due_date' => [
                'nullable',
                'date',
                'after_or_equal:order_date',
            ],

            'fulfilment_mode' => [
                'nullable',
                'in:warehouse,van',
            ],

            'warehouse_id' => [
                'nullable',
                'exists:warehouses,id',
            ],

            'created_by_name' => [
                'nullable',
                'string',
                'max:100',
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            'discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.product_id' => [
                'required',
                'exists:products,id',
            ],

            'items.*.uom_id' => [
                'required',
                'exists:uoms,id',
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'min:0.0001',
            ],

            'items.*.unit_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],
        ]);

        FinancialYearService::assertOpen($validated['order_date']);

        $order = $this->orderService->create(
            $validated,
            auth()->user()
        );

        return $this->flashSuccess(
            'Order booked successfully.',
            'orders.show',
            ['order' => $order]
        );
    }

    public function edit(Order $order): View|RedirectResponse
    {
        if (in_array($order->status, ['converted'], true) || $order->invoice()->exists()) {
            return redirect()->route('orders.show', $order)
                ->with('error', "Converted or invoiced order '{$order->order_no}' cannot be edited to protect financial records.");
        }

        if ($order->status === 'cancelled') {
            return redirect()->route('orders.show', $order)
                ->with('error', "Cancelled order '{$order->order_no}' cannot be edited.");
        }

        if (! in_array($order->status, ['draft', 'pending', 'approved'], true)) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Only draft, pending, or approved orders without invoices can be edited.');
        }

        $order->load([
            'customer.customerType',
            'items.product',
            'items.uom',
            'billingAddress',
            'shippingAddress',
        ]);

        $initialItems = collect(old('items', $order->items->map(function ($item) {
            return [
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name,
                'product_sku' => $item->product?->sku,
                'image_url' => $item->product?->image_url,
                'uom_id' => $item->uom_id,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
                'tax_rate' => (float) ($item->product?->tax_rate ?? 0),
            ];
        })->all()))->values()->all();

        $newProduct = null;
        if (request()->filled('new_product_id')) {
            $newProduct = Product::query()
                ->with(['baseUom', 'productUoms.uom', 'alternateUom'])
                ->where('is_active', true)
                ->find(request()->input('new_product_id'));
        }

        return view('orders.edit', [
            'order' => $order,
            'initialItems' => $initialItems,
            'newProduct' => $newProduct ? [
                'id' => $newProduct->id,
                'name' => $newProduct->name,
                'sku' => $newProduct->sku,
                'base_uom_name' => $newProduct->baseUom?->name,
            ] : null,
            'targetRow' => request()->input('target_row'),

            'customers' => Customer::with('customerType')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),

            'salespersons' => $this->getSalespersons(),

            'products' => Product::with('baseUom')
                ->where('is_active', true)
                ->where(function ($q) use ($order) {
                    $q->where('is_hidden', false)
                        ->orWhereIn('id', $order->items->pluck('product_id'));
                })
                ->orderBy('name')
                ->get(),

            'uoms' => Uom::where(
                'is_active',
                true
            )
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(
        Request $request,
        Order $order
    ): RedirectResponse {
        if (in_array($order->status, ['converted'], true) || $order->invoice()->exists()) {
            return $this->flashError(
                "Converted or invoiced order '{$order->order_no}' cannot be edited."
            );
        }

        if ($order->status === 'cancelled') {
            return $this->flashError(
                "Cancelled order '{$order->order_no}' cannot be edited."
            );
        }

        if (! in_array(
            $order->status,
            ['draft', 'pending', 'approved'],
            true
        )) {
            return $this->flashError(
                'Only draft, pending, or approved orders without invoices can be edited.'
            );
        }

        if ($request->has('terms_of_delivery') && is_string($request->input('terms_of_delivery'))) {
            $normalizedTerms = strtolower(str_replace(' ', '_', trim($request->input('terms_of_delivery'))));
            if (in_array($normalizedTerms, ['freight_inclusive', 'freight_exclusive'], true)) {
                $request->merge(['terms_of_delivery' => $normalizedTerms]);
            }
        }

        $validated = $request->validate([
            'customer_id' => [
                'required',
                'exists:customers,id',
            ],

            'salesperson_id' => [
                'nullable',
                'exists:users,id',
            ],

            'reference_no' => [
                'nullable',
                'string',
                'max:100',
            ],

            'terms_of_delivery' => [
                'nullable',
                'string',
                'in:freight_inclusive,freight_exclusive',
            ],

            'caretaker_phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s()]{7,20}$/',
            ],

            'architect_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'architect_phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s()]{7,20}$/',
            ],

            'payment_terms' => [
                'nullable',
                'string',
            ],

            'advance_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'advance_percentage' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'order_date' => [
                'required',
                'date',
            ],

            'due_date' => [
                'nullable',
                'date',
                'after_or_equal:order_date',
            ],

            'fulfilment_mode' => [
                'nullable',
                'in:warehouse,van',
            ],

            'warehouse_id' => [
                'nullable',
                'exists:warehouses,id',
            ],

            'updated_by_name' => [
                'nullable',
                'string',
                'max:100',
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            'discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'billing_address_id' => [
                'nullable',
                'exists:party_addresses,id',
            ],

            'shipping_address_id' => [
                'nullable',
                'exists:party_addresses,id',
            ],

            'billing_address' => [
                'nullable',
                'string',
            ],

            'shipping_address' => [
                'nullable',
                'string',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.product_id' => [
                'required',
                'exists:products,id',
            ],

            'items.*.uom_id' => [
                'required',
                'exists:uoms,id',
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'min:0.0001',
            ],

            'items.*.unit_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],
        ]);

        FinancialYearService::assertOpen($validated['order_date']);

        $order = $this->orderService->update(
            $order,
            $validated,
            auth()->user()
        );

        return $this->flashSuccess(
            "Order {$order->order_no} updated successfully.",
            'orders.show',
            ['order' => $order]
        );
    }

    public function destroy(
        Request $request,
        Order $order
    ): RedirectResponse|JsonResponse {
        $user = $request->user();
        if ($user && ! $user->hasRole('super-admin') &&
            ! $user->can('orders.manage') &&
            ! $user->can('orders.delete')) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized: You do not have permission to delete orders.',
                ], 403);
            }
            return back()->with('error', 'Unauthorized: You do not have permission to delete orders.');
        }

        $orderNo = $order->order_no;

        if (in_array($order->status, ['converted'], true) || $order->invoice()->exists()) {
            $message = "Cannot delete order '{$orderNo}' because it has already been converted to an invoice. Converted orders cannot be deleted to preserve financial audit trail.";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }
            return back()->with('error', $message);
        }

        try {
            $this->orderService->delete($order, $user ?? auth()->user());

            $message = "Order '{$orderNo}' deleted successfully.";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                ]);
            }

            return $this->flashSuccess($message, 'orders.index');
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return $this->flashError($e->getMessage(), 'orders.index');
        } catch (\Throwable $e) {
            report($e);
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete order: ' . $e->getMessage(),
                ], 500);
            }
            return $this->flashError('Failed to delete order: ' . $e->getMessage(), 'orders.index');
        }
    }

    public function show(Order $order): View
    {
        $order->load([
            'customer.customerType',
            'salesperson',
            'items.product',
            'items.uom',
            'invoice',
            'deliveryChallans',
            'approver',
        ]);
        $order = $this->healMissingOrderRoundOff($order);

        return view(
            'orders.show',
            compact('order')
        );
    }

    protected function healMissingOrderRoundOff(Order $order): Order
    {
        $before = round((float) $order->subtotal + (float) $order->tax_amount, 2);

        /** @var Order $healed */
        $healed = GstTaxCalculationService::healMissingRoundOffOnDocument($order, $before);

        return $healed;
    }

    public function approve(
        Request $request,
        Order $order
    ): RedirectResponse {
        $request->validate([
            'approved_by_name' => ['nullable', 'string', 'max:255'],
            'credit_override_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $actor = $request->user();

        abort_unless($actor instanceof User, 401);

        try {
            $approvedOrder = $this->orderService->approve(
                $order,
                $actor,
                [
                    'credit_override_reason' => $request->input('credit_override_reason'),
                ]
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($e->errors())
                ->with('error', collect($e->errors())->flatten()->first());
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $approvedOrder)
            ->with(
                'status',
                "Order {$approvedOrder->order_no} approved successfully."
            );
    }

    public function convert(
        Request $request,
        Order $order
    ): RedirectResponse {
        try {
            $validated = $request->validate([
                'converted_by_name' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
                'credit_override_reason' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],
            ]);

            $actor = $request->user();

            /*
             * Conversion requires an approved order. Pending/draft
             * orders are approved first so "Convert to Invoice"
             * remains a single action from the UI.
             */
            if (in_array($order->status, ['draft', 'pending'], true)) {
                $order = $this->orderService->approve(
                    $order,
                    $actor,
                    [
                        'credit_override_reason' => $validated['credit_override_reason'] ?? null,
                    ]
                );
            }

            $invoice = $this->orderConversionService
                ->convertToInvoice(
                    $order,
                    $validated['converted_by_name'] ?? null
                );

            return redirect()
                ->route('orders.show', $order)
                ->with(
                    'success',
                    "Order {$order->order_no} converted to invoice {$invoice->invoice_no}."
                );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($e->errors())
                ->with(
                    'error',
                    collect($e->errors())->flatten()->first()
                );
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    public function resolvePrice(
        Request $request
    ): JsonResponse {
        $validated = $request->validate([
            'customer_id' => [
                'required',
                'exists:customers,id',
            ],

            'product_id' => [
                'required',
                'exists:products,id',
            ],

            'uom_id' => [
                'required',
                'exists:uoms,id',
            ],

            'quantity' => [
                'required',
                'numeric',
                'min:0.0001',
            ],
        ]);

        $customer = Customer::findOrFail(
            $validated['customer_id']
        );

        $product = Product::findOrFail(
            $validated['product_id']
        );

        $uom = Uom::findOrFail(
            $validated['uom_id']
        );

        $price = $this->priceMasterService->resolvePrice(
            $customer,
            $product,
            $uom,
            (float) $validated['quantity']
        );

        return response()->json([
            'unit_price' => $price,
            'found' => $price !== null,
        ]);
    }

    protected function generateOrderNo(): string
    {
        $date = now()->format('Ymd');

        $pattern = "ORD-{$date}-%";

        $last = Order::where(
            'order_no',
            'like',
            $pattern
        )
            ->orderByDesc('order_no')
            ->value('order_no');

        $sequence = $last
            ? (int) Str::afterLast(
                $last,
                '-'
            ) + 1
            : 1;

        return sprintf(
            'ORD-%s-%04d',
            $date,
            $sequence
        );
    }

    public function cancel(
        Request $request,
        Order $order
    ): RedirectResponse {
        $request->validate([
            'cancelled_by_name' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $actor = $request->user();

        abort_unless($actor instanceof User, 401);

        $cancelledOrder = $this->orderService->cancel(
            $order,
            $actor
        );

        return redirect()
            ->route('orders.show', $cancelledOrder)
            ->with(
                'success',
                "Order {$cancelledOrder->order_no} cancelled successfully."
            );
    }
    
    public function bulkApprove(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_ids' => [
                'required',
                'array',
                'min:1',
            ],
            'order_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:orders,id',
            ],
        ]);

        $actor = $request->user();

        abort_unless($actor instanceof User, 401);

        $count = $this->orderService->bulkApprove(
            $validated['order_ids'],
            $actor
        );

        return redirect()
            ->route('orders.index')
            ->with(
                'success',
                "{$count} order(s) approved successfully."
            );
    }

    public function bulkConvert(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'order_ids' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],

            'order_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:orders,id',
            ],
        ]);

        try {
            $actor = $request->user();

            foreach ($validated['order_ids'] as $orderId) {
                $order = Order::query()->find($orderId);
                if ($order && in_array($order->status, ['draft', 'pending'], true)) {
                    $this->orderService->approve($order, $actor);
                }
            }

            $invoices = $this->orderConversionService->convertMany(
                $validated['order_ids'],
                $actor?->name
            );

            return $this->flashSuccess(
                count($invoices).
                ' order(s) converted to invoice(s) successfully.'
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->flashError(
                collect($e->errors())->flatten()->first() ?? 'Unable to convert selected orders.'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->flashError(
                $e->getMessage()
            );
        }
    }
    public function export(
        Request $request
    ): Response|StreamedResponse {
        $format = strtolower((string) $request->input('format', $request->input('export', 'csv')));
        if (! in_array($format, ['csv', 'xlsx', 'excel', 'pdf'], true)) {
            $format = 'csv';
        }

        $orders = $this->filteredOrdersQuery($request)
            ->with([
                'customer.area',
                'salesperson',
                'warehouse',
                'items.product.brand',
                'items.uom',
            ])
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get();

        $filename = 'Sales-Orders-' . now()->format('Ymd-His');

        $headers = [
            'Order No',
            'Order Date',
            'Due Date',
            'Customer Name',
            'Customer Code',
            'Customer GSTIN',
            'Customer Phone',
            'Customer Area',
            'Salesperson',
            'Warehouse',
            'Status',
            'Fulfilment Mode',
            'Back Order',
            'Billing Address',
            'Shipping Address',
            'Payment Terms',
            'Terms of Delivery',
            'Reference No',
            'Subtotal (₹)',
            'Discount (₹)',
            'Tax Amount (₹)',
            'Grand Total (₹)',
            'Advance Amount (₹)',
            'Balance Due (₹)',
            'Advance %',
            'Total Items',
            'Notes',
            'Approved By',
            'Approved At',
            'Created Date',
        ];

        $masterRows = [];
        $itemsRows = [];
        $totalSum = 0;

        foreach ($orders as $order) {
            $totalSum += (float) $order->grand_total;
            $masterRows[] = [
                $order->order_no,
                $order->order_date?->format('d/m/Y') ?? '—',
                $order->due_date?->format('d/m/Y') ?? '—',
                $order->customer?->name ?? '—',
                $order->customer?->code ?? '—',
                $order->customer?->gstin ?? '—',
                $order->customer?->phone ?? '—',
                $order->customer?->area?->name ?? '—',
                $order->salesperson?->name ?? ($order->salesperson_name ?? '—'),
                $order->warehouse?->name ?? '—',
                ucfirst($order->status),
                ucfirst($order->fulfilment_mode ?? 'Direct'),
                $order->back_order ? 'Yes' : 'No',
                $order->billing_address ?: ($order->customer?->address ?: '—'),
                $order->shipping_address ?: ($order->billing_address ?: ($order->customer?->address ?: '—')),
                $order->payment_terms ?: '—',
                $order->terms_of_delivery ?: '—',
                $order->reference_no ?: '—',
                number_format((float) $order->subtotal, 2, '.', ''),
                number_format((float) $order->discount_amount, 2, '.', ''),
                number_format((float) $order->tax_amount, 2, '.', ''),
                number_format((float) $order->grand_total, 2, '.', ''),
                number_format((float) $order->advance_amount, 2, '.', ''),
                number_format((float) ($order->balance_amount ?? ($order->grand_total - $order->advance_amount)), 2, '.', ''),
                $order->advance_percentage ? $order->advance_percentage . '%' : '0%',
                $order->items->count(),
                $order->notes ?: '—',
                $order->approved_by_name ?: '—',
                $order->approved_at?->format('d/m/Y H:i') ?? '—',
                $order->created_at?->format('d/m/Y H:i') ?? '—',
            ];

            foreach ($order->items as $item) {
                $itemsRows[] = [
                    $order->order_no,
                    $order->order_date?->format('d/m/Y') ?? '—',
                    $order->customer?->name ?? '—',
                    $order->customer?->code ?? '—',
                    $item->product?->name ?? '—',
                    $item->product?->sku ?? '—',
                    $item->product?->brand?->name ?? '—',
                    $item->product?->hsn_code ?? '—',
                    number_format((float) $item->quantity, 2, '.', ''),
                    number_format((float) $item->delivered_qty, 2, '.', ''),
                    $item->uom?->code ?? ($item->product?->baseUom?->code ?? '—'),
                    number_format((float) $item->unit_price, 2, '.', ''),
                    number_format((float) $item->line_total, 2, '.', ''),
                ];
            }
        }

        if ($format === 'xlsx' || $format === 'excel') {
            $sheets = [
                [
                    'title' => 'Orders',
                    'headers' => $headers,
                    'rows' => $masterRows,
                    'meta' => [
                        '_title' => 'Sales Orders Report',
                        'Total Orders' => count($masterRows),
                        'Total Value' => '₹ ' . number_format($totalSum, 2),
                        'Exported At' => now()->format('d M Y H:i:s'),
                    ],
                    'totals' => ['Total Order Value' => '₹ ' . number_format($totalSum, 2)],
                ],
                [
                    'title' => 'Order Items',
                    'headers' => ['Order No', 'Order Date', 'Customer Name', 'Customer Code', 'Product Name', 'SKU / Part No', 'Brand', 'HSN/SAC', 'Ordered Qty', 'Delivered Qty', 'UOM', 'Unit Price (₹)', 'Line Total (₹)'],
                    'rows' => $itemsRows,
                    'meta' => ['_title' => 'Sales Order Line Items (' . count($itemsRows) . ' Items)'],
                ],
            ];

            return DocumentExporter::exportMultiSheetExcel($filename . '.xlsx', $sheets);
        }

        if ($format === 'csv') {
            return DocumentExporter::exportCsv($filename . '.csv', $headers, $masterRows, [
                '_title' => 'Sales Orders Report',
                'Total Records' => count($masterRows),
                'Exported At' => now()->format('d M Y H:i:s'),
            ], ['Total Order Value' => '₹ ' . number_format($totalSum, 2)]);
        }

        return ReportExporter::pdf($filename . '.pdf', 'Sales Orders Report', $headers, $masterRows, [
            'Generated' => now()->format('d M Y H:i'),
            'Total Orders' => (string) count($masterRows),
            'Total Value' => '₹ ' . number_format($totalSum, 2),
        ]);
    }

    public function exportSingle(Order $order, string $format): Response|StreamedResponse
    {
        $format = strtolower($format);
        abort_unless(in_array($format, ['pdf', 'xlsx', 'excel', 'csv'], true), 404);

        return DocumentExporter::exportSalesOrder($order, $format);
    }

    public function pdf(
        Request $request
    ): Response {
        $query = $this->filteredOrdersQuery($request)
            ->with([
                'customer',
                'salesperson',
            ])
            ->orderByDesc('order_date')
            ->orderByDesc('id');

        if ($request->filled('q')) {
            $query->limit(1000);
        }

        $orders = $query->get();

        $pdf = Pdf::loadView(
            'orders.pdf',
            compact('orders')
        )->setPaper('a4', 'landscape');

        return $request->boolean('download')
            ? $pdf->download(
                'orders-'.now()->format('Ymd-His').'.pdf'
            )
            : $pdf->stream(
                'orders-'.now()->format('Ymd-His').'.pdf'
            );
    }

    protected function filteredOrdersQuery(
        Request $request
    ) {
        return Order::query()
            ->when(
                $request->filled('q'),
                function ($query) use ($request) {
                    $search = trim($request->input('q'));

                    if ($search === '') {
                        return;
                    }

                    $query->where(function ($q) use ($search) {
                        $q->where(
                            'order_no',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhereHas(
                            'customer',
                            function ($customerQuery) use ($search) {
                                $customerQuery
                                    ->where(
                                        'name',
                                        'like',
                                        "%{$search}%"
                                    )
                                    ->orWhere(
                                        'code',
                                        'like',
                                        "%{$search}%"
                                    );
                            }
                        );
                    });
                }
            )
            ->when(
                $request->filled('customer_id'),
                fn ($q) => $q->where(
                    'customer_id',
                    $request->input('customer_id')
                )
            )
            ->when(
                $request->filled('salesperson_id'),
                fn ($q) => $q->where(
                    'salesperson_id',
                    $request->input('salesperson_id')
                )
            )
            ->when(
                $request->filled('status'),
                fn ($q) => $q->where(
                    'status',
                    $request->input('status')
                )
            )
            ->when(
                $request->filled('area_id'),
                fn ($q) => $q->whereHas(
                    'customer',
                    fn ($customerQuery) => $customerQuery->where(
                        'area_id',
                        $request->input('area_id')
                    )
                )
            )
            ->when(
                $request->filled('date_from'),
                fn ($q) => $q->whereDate(
                    'order_date',
                    '>=',
                    $request->input('date_from')
                )
            )
            ->when(
                $request->filled('date_to'),
                fn ($query) => $query->whereDate(
                    'order_date',
                    '<=',
                    $request->input('date_to')
                )
            );
    }

    public function getSalespersons(): \Illuminate\Database\Eloquent\Collection
    {
        return \App\Http\Controllers\Sales\InvoiceController::getSalespersons();
    }
}