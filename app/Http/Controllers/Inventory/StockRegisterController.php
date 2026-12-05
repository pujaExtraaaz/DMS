<?php

namespace App\Http\Controllers\Inventory;

use App\Domains\Catalog\Models\Brand;
use App\Domains\Catalog\Models\Category;
use App\Domains\Inventory\Services\InTransitStockService;
use App\Domains\Master\Models\Product;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Purchasing\Models\PurchaseInvoice;
use App\Domains\Purchasing\Services\PurchaseOrderService;
use App\Domains\Sync\Support\SyncGuard;
use App\Http\Controllers\Controller;
use App\Support\DocumentExporter;
use App\Support\ReportExporter;
use App\Support\Traits\SortableAndSearchable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockRegisterController extends Controller
{
    use SortableAndSearchable;

    public function __construct(
        protected InTransitStockService $inTransitStockService,
        protected PurchaseOrderService $purchaseOrderService
    ) {}

    public function index(Request $request): View|Response|StreamedResponse
    {
        $query = $this->inTransitStockService->buildStockQuery($request);

        $allowedSorts = [
            'product' => function ($q, $dir) {
                $q->join('products', 'stock_levels.product_id', '=', 'products.id')
                  ->orderBy('products.name', $dir);
            },
            'sku' => function ($q, $dir) {
                $q->join('products', 'stock_levels.product_id', '=', 'products.id')
                  ->orderBy('products.sku', $dir);
            },
            'warehouse' => function ($q, $dir) {
                $q->join('warehouses', 'stock_levels.warehouse_id', '=', 'warehouses.id')
                  ->orderBy('warehouses.name', $dir);
            },
            'physical_stock' => 'stock_levels.quantity',
            'quantity' => 'stock_levels.quantity',
            'in_transit' => 'transit_agg.in_transit_qty',
            'total_expected' => DB::raw('(stock_levels.quantity + COALESCE(transit_agg.in_transit_qty, 0))'),
            'expected_delivery_date' => 'transit_agg.next_delivery_date',
        ];

        $sortData = $this->applySorting(
            $query,
            $request,
            $allowedSorts,
            defaultSort: 'product',
            defaultDirection: 'asc'
        );

        if ($export = $this->exportStock($request, $query)) {
            return $export;
        }

        $perPage = (int) $request->input('per_page', 20);
        if ($perPage < 5 || $perPage > 100) {
            $perPage = 20;
        }

        $stockRecords = $query->paginate($perPage)->withQueryString();

        // Only seed the selected product — search is AJAX (avoids ~MB page payloads).
        $products = collect();
        if ($request->filled('product_id')) {
            $products = Product::query()
                ->whereKey($request->input('product_id'))
                ->get(['id', 'name', 'sku']);
        }

        return view('inventory.stock-register.index', [
            'stockRecords' => $stockRecords,
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(),
            'products' => $products,
            'productSearchUrl' => route('inventory.transfers.search-products'),
            'filters' => $request->only([
                'warehouse_id',
                'product_id',
                'category_id',
                'brand_id',
                'search',
                'stock_status',
                'expected_delivery_date',
                'delivery_date_from',
                'delivery_date_to',
                'per_page'
            ]),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    /**
     * AJAX endpoint to fetch incoming purchase invoices for a product and warehouse.
     */
    public function inTransitDetails(Request $request, int $productId, ?int $warehouseId = null): JsonResponse
    {
        $details = $this->inTransitStockService->getInTransitDetails($productId, $warehouseId);
        $product = Product::select('id', 'name', 'sku', 'serial_no')->find($productId);
        $warehouse = $warehouseId ? Warehouse::select('id', 'name')->find($warehouseId) : null;

        return response()->json([
            'success' => true,
            'product' => $product,
            'warehouse' => $warehouse,
            'invoices' => $details,
            'total_in_transit' => (float) $details->sum('in_transit_qty'),
        ]);
    }

    /**
     * Bulk-receive in-transit stock for selected product + warehouse rows.
     */
    public function receiveInTransit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'actual_material_receipt_date' => 'required|date',
            'rows' => 'required|array|min:1',
            'rows.*.product_id' => 'required|integer',
            'rows.*.warehouse_id' => 'required|integer',
            'item_ids' => 'nullable|array',
            'item_ids.*' => 'integer',
        ]);

        @set_time_limit(180);

        $selectedItemIds = collect($validated['item_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $pairs = collect($validated['rows'])
            ->map(fn ($row) => [
                'product_id' => (int) $row['product_id'],
                'warehouse_id' => (int) $row['warehouse_id'],
            ])
            ->filter(fn ($row) => $row['product_id'] > 0 && $row['warehouse_id'] > 0)
            ->unique(fn ($row) => $row['product_id'].':'.$row['warehouse_id'])
            ->values()
            ->all();

        $lines = $this->inTransitStockService->getInTransitLinesForPairs($pairs, $selectedItemIds);

        if ($lines->isEmpty()) {
            return back()->with('error', 'No in-transit stock found for the selected rows.');
        }

        $invoicePayloads = [];
        foreach ($lines as $line) {
            $invoiceId = (int) $line['invoice_id'];
            $invoicePayloads[$invoiceId] ??= [];
            $invoicePayloads[$invoiceId][] = [
                'id' => (int) $line['item_id'],
                'receive_qty' => (float) $line['in_transit_qty'],
            ];
        }

        $invoices = PurchaseInvoice::query()
            ->with(['items.product.baseUom', 'items.uom'])
            ->whereIn('id', array_keys($invoicePayloads))
            ->get()
            ->keyBy('id');

        $receivedInvoices = 0;
        $receivedLines = 0;
        $errors = [];

        try {
            // Mute Books sync observers — StockLevel updates were re-pushing full warehouse
            // openings (hundreds of products) and timing out the request.
            SyncGuard::withoutObservers(function () use (
                $invoicePayloads,
                $invoices,
                $validated,
                $request,
                &$receivedInvoices,
                &$receivedLines,
                &$errors
            ) {
                DB::transaction(function () use (
                    $invoicePayloads,
                    $invoices,
                    $validated,
                    $request,
                    &$receivedInvoices,
                    &$receivedLines,
                    &$errors
                ) {
                    foreach ($invoicePayloads as $invoiceId => $items) {
                        $invoice = $invoices->get($invoiceId);
                        if (! $invoice || ! $invoice->canReceiveMaterial()) {
                            $errors[] = 'Invoice #'.$invoiceId.' cannot receive material.';
                            continue;
                        }

                        try {
                            $this->purchaseOrderService->receiveMaterial(
                                $invoice,
                                [
                                    'actual_material_receipt_date' => $validated['actual_material_receipt_date'],
                                    'items' => $items,
                                ],
                                $request->user(),
                                ['use_transaction' => false, 'skip_fresh' => true]
                            );
                            $receivedInvoices++;
                            $receivedLines += count($items);
                        } catch (ValidationException $e) {
                            $errors[] = collect($e->errors())->flatten()->first()
                                ?: 'Validation failed for invoice '.$invoice->invoice_no;
                        } catch (\Throwable $e) {
                            $errors[] = 'Failed on '.$invoice->invoice_no.': '.$e->getMessage();
                        }
                    }

                    if ($receivedInvoices === 0) {
                        throw ValidationException::withMessages([
                            'rows' => $errors[0] ?? 'Failed to receive selected in-transit stock.',
                        ]);
                    }
                });
            });
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first()
                ?? 'Failed to receive selected in-transit stock.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to receive selected in-transit stock: '.$e->getMessage());
        }

        $message = "Received {$receivedLines} line(s) across {$receivedInvoices} invoice(s). Stock moved to physical.";
        if ($errors !== []) {
            $message .= ' Some items could not be received: '.implode(' ', array_slice($errors, 0, 3));
        }

        return $this->flashSuccess($message, 'inventory.stock-register.index');
    }

    protected function exportStock(Request $request, $query): Response|StreamedResponse|null
    {
        $format = strtolower((string) ($request->input('export') ?: $request->input('format') ?: ''));
        if (! in_array($format, ['xlsx', 'csv', 'pdf'], true)) {
            return null;
        }

        $records = (clone $query)->get();

        $headers = [
            'SKU', 'Product Name', 'Brand', 'Category', 'Warehouse',
            'Physical Stock', 'In-Transit Stock', 'Total Expected Stock',
            'Expected Delivery Date', 'Base UOM', 'Purchase Price (₹)', 'Selling Price (₹)', 'Inventory Valuation (₹)'
        ];

        $rows = $records->map(function ($row) {
            $product = $row->product;
            $warehouse = $row->warehouse;
            $qty = (float) ($row->quantity ?? 0);
            $inTransit = (float) ($row->in_transit_quantity ?? 0);
            $totalExpected = (float) ($row->total_expected_quantity ?? ($qty + $inTransit));
            $purchasePrice = (float) ($product?->purchase_price ?? 0);
            $sellingPrice = (float) ($product?->selling_price ?? 0);
            $valuation = round($qty * $purchasePrice, 2);

            return [
                'SKU' => $product?->sku ?? $product?->code ?? '',
                'Product Name' => $product?->name ?? '',
                'Brand' => $product?->brand?->name ?? '',
                'Category' => $product?->category?->name ?? '',
                'Warehouse' => $warehouse?->name ?? '',
                'Physical Stock' => $qty,
                'In-Transit Stock' => $inTransit,
                'Total Expected Stock' => $totalExpected,
                'Expected Delivery Date' => $row->expected_delivery_date ? (string) $row->expected_delivery_date : '',
                'Base UOM' => $product?->baseUom?->name ?? $product?->baseUom?->code ?? '',
                'Purchase Price (₹)' => number_format($purchasePrice, 2, '.', ''),
                'Selling Price (₹)' => number_format($sellingPrice, 2, '.', ''),
                'Inventory Valuation (₹)' => number_format($valuation, 2, '.', ''),
            ];
        })->all();

        if ($format === 'xlsx') {
            return DocumentExporter::exportTabular('stock-register-' . now()->format('Y-m-d'), 'Stock Register Inventory', $headers, array_map(fn ($r) => array_values($r), $rows), 'xlsx');
        }

        if ($format === 'csv') {
            return ReportExporter::csv($rows, $headers, 'stock-register-' . now()->format('Y-m-d') . '.csv');
        }

        return ReportExporter::pdf($rows, array_combine($headers, $headers), 'Stock Register Report', 'stock-register-' . now()->format('Y-m-d') . '.pdf');
    }
}
