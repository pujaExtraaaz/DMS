<?php

namespace App\Http\Controllers\Reporting;

use App\Domains\Catalog\Models\Brand;
use App\Domains\Catalog\Models\Category;
use App\Domains\Delivery\Models\Delivery;
use App\Domains\Inventory\Models\Purchase;
use App\Domains\Purchasing\Models\PurchaseInvoice;
use App\Domains\Purchasing\Models\PurchaseOrder;
use App\Domains\Purchasing\Models\SupplierPayable;
use App\Domains\Inventory\Models\StockLevel;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Order\Models\Order;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Payment\Models\OutstandingLedger;
use App\Domains\Payment\Models\Payment;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\Quotation;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ReportExporter;
use App\Support\Traits\SortableAndSearchable;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    use SortableAndSearchable;

    public function quotations(Request $request): View|Response
    {
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);

        $quotationQuery = Quotation::query()
            ->with(['customer', 'salesperson', 'convertedOrder'])
            ->whereDate('quotation_date', '>=', $dateFrom)
            ->whereDate('quotation_date', '<=', $dateTo)
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('salesperson_id'), fn ($q) => $q->where('salesperson_id', $request->salesperson_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('branch_id'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('branch_id', $request->branch_id)));

        $this->applySearch($quotationQuery, $request->input('search'), ['quotation_no', 'status', 'title'], [
            'customer' => ['name', 'code'],
            'salesperson' => ['name'],
        ]);

        $sortData = $this->applySorting(
            $quotationQuery,
            $request,
            [
                'quotation_date' => 'quotation_date',
                'quotation_no' => 'quotation_no',
                'customer' => function ($q, $dir) {
                    $q->leftJoin('customers', 'quotations.customer_id', '=', 'customers.id')
                        ->orderByRaw('LOWER(TRIM(customers.name)) '.$dir)
                        ->select('quotations.*');
                },
                'salesperson' => function ($q, $dir) {
                    $q->leftJoin('users as qt_salespeople', 'quotations.salesperson_id', '=', 'qt_salespeople.id')
                        ->orderByRaw('LOWER(TRIM(qt_salespeople.name)) '.$dir)
                        ->select('quotations.*');
                },
                'status' => 'status',
                'grand_total' => 'grand_total',
                'total' => 'grand_total',
            ],
            defaultSort: 'quotation_date',
            defaultDirection: 'desc'
        );

        $quotations = $quotationQuery->get();

        $summary = [
            'count' => $quotations->count(),
            'total' => dms_round_total($quotations->sum('grand_total')),
            'converted' => $quotations->whereNotNull('converted_order_id')->count(),
            'open' => $quotations->whereIn('status', ['draft', 'sent', 'accepted'])->count(),
        ];

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf'], true)) {
            $headers = ['Date', 'Quotation No', 'Customer', 'Salesperson', 'Status', 'Subtotal', 'Tax', 'Grand Total', 'Converted Order'];
            $rows = $quotations->map(fn (Quotation $q) => [
                optional($q->quotation_date)->format('Y-m-d'),
                $q->quotation_no,
                $q->customer?->name,
                $q->salesperson?->name,
                $q->status,
                number_format((float) $q->subtotal, 2, '.', ''),
                number_format((float) $q->tax_amount, 2, '.', ''),
                dms_format_total($q->grand_total),
                $q->convertedOrder?->order_no ?: ($q->converted_order_id ? '#'.$q->converted_order_id : ''),
            ])->all();
            $filename = 'quotations-'.$dateFrom.'-to-'.$dateTo.'.'.$export;
            $meta = ['Period' => "{$dateFrom} → {$dateTo}", 'Quotations' => $summary['count'], 'Grand Total' => '₹ '.dms_format_total($summary['total'])];

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $rows)
                : ReportExporter::pdf($filename, 'Quotation Register', $headers, $rows, $meta);
        }

        return view('reporting.quotations', array_merge([
            'quotations' => $quotations,
            'summary' => $summary,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
            'integrity' => $this->reportIntegrityHints(),
        ], $this->filterOptions()));
    }

    public function purchaseOrders(Request $request): RedirectResponse
    {
        // Purchase Order Register is merged into Purchase Register.
        return redirect()->route('reports.purchase-register', array_merge(
            $request->query(),
            ['doc_type' => $request->input('doc_type', 'purchase_order')]
        ));
    }

    public function sales(Request $request)
    {
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);

        $invoiceQuery = Invoice::query()
            ->with(['customer', 'items.product', 'items.uom', 'salesperson'])
            ->whereDate('invoice_date', '>=', $dateFrom)
            ->whereDate('invoice_date', '<=', $dateTo)
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('salesperson_id'), function ($q) use ($request) {
                if ($request->salesperson_id === 'unassigned') {
                    $q->whereNull('salesperson_id');
                } else {
                    $q->where('salesperson_id', $request->salesperson_id);
                }
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->input('balance') === 'collected', function ($q) {
                $q->where(function ($inner) {
                    $inner->where('status', 'paid')
                        ->orWhereColumn('paid_amount', '>=', 'grand_total');
                });
            })
            ->when($request->input('balance') === 'outstanding', function ($q) {
                $q->whereNotIn('status', ['cancelled', 'canceled', 'draft'])
                    ->whereColumn('paid_amount', '<', 'grand_total');
            })
            ->when($request->filled('branch_id'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('branch_id', $request->branch_id)))
            ->when($request->filled('product_id') || $request->filled('brand_id') || $request->filled('category_id'), function ($q) use ($request) {
                $q->whereHas('items.product', function ($p) use ($request) {
                    $p->when($request->filled('product_id'), fn ($x) => $x->where('id', $request->product_id))
                        ->when($request->filled('brand_id'), fn ($x) => $x->where('brand_id', $request->brand_id))
                        ->when($request->filled('category_id'), fn ($x) => $x->where('category_id', $request->category_id));
                });
            });

        $this->applySearch($invoiceQuery, $request->input('search'), ['invoice_no', 'status'], [
            'customer' => ['name', 'code'],
            'salesperson' => ['name'],
        ]);

        $sortData = $this->applySorting(
            $invoiceQuery,
            $request,
            [
                'invoice_no' => 'invoice_no',
                'invoice_date' => 'invoice_date',
                'customer' => function ($q, $dir) {
                    $q->leftJoin('customers', 'invoices.customer_id', '=', 'customers.id')
                        ->orderByRaw('LOWER(TRIM(customers.name)) '.$dir)
                        ->select('invoices.*');
                },
                'salesperson' => function ($q, $dir) {
                    $q->leftJoin('users as sales_salespeople', 'invoices.salesperson_id', '=', 'sales_salespeople.id')
                        ->orderByRaw('LOWER(TRIM(sales_salespeople.name)) '.$dir)
                        ->select('invoices.*');
                },
                'status' => 'status',
                'grand_total' => 'grand_total',
                'total' => 'grand_total',
                'subtotal' => 'subtotal',
                'tax_amount' => 'tax_amount',
                'paid_amount' => 'paid_amount',
            ],
            defaultSort: 'invoice_date',
            defaultDirection: 'desc'
        );

        $invoices = $invoiceQuery->get();

        // Natural document-number order (AVIT26-27001 before AVIT26-27002, and 2 before 11).
        if (($sortData['sort'] ?? '') === 'invoice_no') {
            $invoices = $invoices
                ->sort(function ($a, $b) use ($sortData) {
                    $cmp = strnatcasecmp((string) $a->invoice_no, (string) $b->invoice_no);

                    return ($sortData['direction'] ?? 'asc') === 'desc' ? -$cmp : $cmp;
                })
                ->values();
        }

        $totalSubtotal = $invoices->sum('subtotal');
        $totalTax = $invoices->sum('tax_amount');
        $totalGross = dms_round_total($invoices->sum('grand_total'));
        $totalCollected = $invoices->sum('paid_amount');
        $totalOutstanding = $totalGross - $totalCollected;

        $summary = [
            'count' => $invoices->count(),
            'subtotal' => $totalSubtotal,
            'tax' => $totalTax,
            'total' => $totalGross,
            'collected' => $totalCollected,
            'outstanding' => $totalOutstanding,
            'percentage_collected' => $totalGross > 0 ? round(($totalCollected / $totalGross) * 100, 2) : 0,
        ];

        $byStatus = $invoices->groupBy('status')->map->count();
        $byCustomer = $invoices->groupBy('customer_id')->map(fn ($group) => [
            'customer' => $group->first()->customer->name,
            'count' => $group->count(),
            'total' => dms_round_total($group->sum(fn ($inv) => dms_round_total($inv->grand_total))),
            'collected' => (float) $group->sum('paid_amount'),
        ]);

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf'], true)) {
            $headers = ['Date', 'Invoice No', 'Customer', 'Salesperson', 'Subtotal', 'Tax', 'Grand Total', 'Paid', 'Outstanding', 'Status'];
            $rows = $invoices->map(fn (Invoice $i) => [
                optional($i->invoice_date)->format('Y-m-d'),
                $i->invoice_no,
                $i->customer?->name,
                $i->salesperson?->name,
                number_format((float) $i->subtotal, 2, '.', ''),
                number_format((float) $i->tax_amount, 2, '.', ''),
                dms_format_total($i->grand_total),
                number_format((float) $i->paid_amount, 2, '.', ''),
                dms_format_total(((float) $i->grand_total) - ((float) $i->paid_amount)),
                $i->status,
            ])->all();
            $filename = 'sales-'.$dateFrom.'-to-'.$dateTo.'.'.$export;
            $meta = ['Period' => "{$dateFrom} → {$dateTo}", 'Invoices' => $summary['count'], 'Grand Total' => '₹ '.dms_format_total($summary['total'])];

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $rows)
                : ReportExporter::pdf($filename, 'Sales Register', $headers, $rows, $meta);
        }

        return view('reporting.sales', array_merge([
            'invoices' => $invoices,
            'summary' => $summary,
            'byStatus' => $byStatus,
            'byCustomer' => $byCustomer,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
            'integrity' => $this->reportIntegrityHints(),
        ], $this->filterOptions()));
    }

    public function stock(Request $request)
    {
        // Books openings land in acct_stock_godown_openings; DMS Stock Report reads stock_levels.
        if (StockLevel::query()->doesntExist()) {
            \App\Support\StockLevelsFromBooks::sync();
        }

        $includeArchived = $request->boolean('include_archived');

        $query = StockLevel::query()
            ->with(['product.brand', 'product.category', 'product.baseUom', 'uom', 'warehouse'])
            ->whereHas('product', fn ($p) => $p->whereNull('deleted_at'))
            ->unless($includeArchived, function ($q) {
                $q->whereIn('stock_levels.warehouse_id', Warehouse::query()
                    ->whereNull('deleted_at')
                    ->where('is_active', true)
                    ->select('id'));
            })
            ->when($request->boolean('low_only'), fn ($q) => $q->where('quantity', '<', 10))
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->product_id))
            ->when($request->filled('brand_id') || $request->filled('category_id'), function ($q) use ($request) {
                $q->whereHas('product', function ($p) use ($request) {
                    $p->when($request->filled('brand_id'), fn ($x) => $x->where('brand_id', $request->brand_id))
                        ->when($request->filled('category_id'), fn ($x) => $x->where('category_id', $request->category_id));
                });
            });

        $this->applySearch($query, $request->input('search'), [], [
            'product' => ['name', 'sku', 'barcode'],
            'warehouse' => ['name'],
        ]);

        [$sort, $direction] = $this->applySorting(
            $query,
            $request,
            [
                'product' => function ($q, $dir) {
                    $q->leftJoin('products as sl_products', 'stock_levels.product_id', '=', 'sl_products.id')
                        ->orderBy('sl_products.name', $dir)
                        ->select('stock_levels.*');
                },
                'brand' => function ($q, $dir) {
                    $q->leftJoin('products as sl_products', 'stock_levels.product_id', '=', 'sl_products.id')
                        ->leftJoin('brands as sl_brands', 'sl_products.brand_id', '=', 'sl_brands.id')
                        ->orderBy('sl_brands.name', $dir)
                        ->select('stock_levels.*');
                },
                'warehouse' => function ($q, $dir) {
                    $q->leftJoin('warehouses as sl_warehouses', 'stock_levels.warehouse_id', '=', 'sl_warehouses.id')
                        ->orderBy('sl_warehouses.name', $dir)
                        ->select('stock_levels.*');
                },
                'quantity' => 'quantity',
                'qty' => 'quantity',
            ],
            'product',
            'asc'
        );

        $stockLevels = $query->get()
            ->groupBy(fn (StockLevel $l) => $l->product_id.'_'.($l->warehouse_id ?? 0))
            ->map(function ($group) {
                /** @var StockLevel $first */
                $first = $group->first();
                if ($group->count() === 1) {
                    return $first;
                }

                $conversionService = app(\App\Domains\Master\Services\UomConversionService::class);
                $baseUom = $first->product?->baseUom;
                $totalQty = 0.0;
                foreach ($group as $row) {
                    $qty = (float) $row->quantity;
                    if ($baseUom && $row->uom_id && (int) $row->uom_id !== (int) $baseUom->id && $first->product) {
                        $qty *= $conversionService->getConversionFactor($first->product, $row->uom);
                    }
                    $totalQty += $qty;
                }

                $cloned = clone $first;
                $cloned->quantity = $totalQty;
                if ($baseUom) {
                    $cloned->setRelation('uom', $baseUom);
                }

                return $cloned;
            })
            ->values();

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf', 'excel', 'xlsx'], true)) {
            $headers = ['Product', 'Brand', 'Category', 'Warehouse', 'UOM', 'Quantity'];
            $rows = $stockLevels->map(fn ($l) => [
                $l->product?->name,
                $l->product?->brand?->name,
                $l->product?->category?->name,
                $l->warehouse?->name,
                $l->uom?->code,
                (float) $l->quantity,
            ])->all();
            $filename = 'stock-'.now()->format('Ymd-His').'.'.($export === 'excel' ? 'xlsx' : $export);

            if ($export === 'csv') {
                return ReportExporter::csv($filename, $headers, $rows);
            }
            if ($export === 'pdf') {
                return ReportExporter::pdf($filename, 'Stock Report', $headers, $rows, ['Generated' => now()->format('d M Y H:i')]);
            }

            return \App\Support\DocumentExporter::exportExcel($filename, 'Stock Report', $headers, $rows, ['Generated' => now()->format('d M Y H:i')]);
        }

        return view('reporting.stock', array_merge(compact('stockLevels', 'sort', 'direction'), [
            'integrity' => $this->reportIntegrityHints(),
        ], $this->filterOptions()));
    }

    public function payments(Request $request): View|Response
    {
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);

        $paymentQuery = Payment::query()
            ->with(['customer', 'invoice'])
            ->whereBetween('paid_at', [$dateFrom, $dateTo])
            ->where('status', 'completed')
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('salesperson_id'), fn ($q) => $q->whereHas('invoice', fn ($i) => $i->where('salesperson_id', $request->salesperson_id)));

        $this->applySearch($paymentQuery, $request->input('search'), ['payment_no', 'method', 'status'], [
            'customer' => ['name', 'code'],
            'invoice' => ['invoice_no'],
        ]);

        $payments = $paymentQuery->orderBy('paid_at')->get();

        $byMethod = $payments->groupBy('method')->map->sum('amount');

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf'], true)) {
            $headers = ['Date', 'Payment No', 'Customer', 'Invoice', 'Method', 'Amount', 'Status'];
            $rows = $payments->map(fn (Payment $p) => [
                optional($p->paid_at)->format('Y-m-d'),
                $p->payment_no ?? $p->id,
                $p->customer?->name,
                $p->invoice?->invoice_no,
                strtoupper((string) $p->method),
                number_format((float) $p->amount, 2, '.', ''),
                $p->status,
            ])->all();
            $filename = 'payments-'.$dateFrom.'-to-'.$dateTo.'.'.$export;

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $rows)
                : ReportExporter::pdf($filename, 'Payments Report', $headers, $rows, [
                    'Period' => "{$dateFrom} → {$dateTo}",
                    'Total' => '₹ '.dms_format_total($payments->sum('amount')),
                ]);
        }

        return view('reporting.payments', array_merge(
            compact('payments', 'byMethod', 'dateFrom', 'dateTo'),
            ['integrity' => $this->reportIntegrityHints()],
            $this->filterOptions()
        ));
    }

    public function outstanding(Request $request)
    {
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);

        $customerQuery = Customer::where('is_active', true)
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('id', $request->customer_id));

        $this->applySearch($customerQuery, $request->input('search'), ['name', 'code']);

        $customers = $customerQuery->orderBy('name')->get();

        $balances = $customers->map(function ($customer) {
            $latest = OutstandingLedger::where('customer_id', $customer->id)->orderByDesc('id')->first();

            return [
                'customer' => $customer,
                'balance' => (float) ($latest?->balance ?? 0),
            ];
        })->filter(fn ($row) => $row['balance'] != 0)->values();

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf'], true)) {
            $headers = ['Customer', 'Balance'];
            $rows = $balances->map(fn ($r) => [$r['customer']->name, number_format((float) $r['balance'], 2, '.', '')])->all();
            $filename = 'outstanding-'.now()->format('Ymd-His').'.'.$export;

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $rows)
                : ReportExporter::pdf($filename, 'Outstanding Report', $headers, $rows, ['Total' => '₹ '.dms_format_total($balances->sum('balance'))]);
        }

        return view('reporting.outstanding', array_merge(compact('balances', 'dateFrom', 'dateTo'), [
            'integrity' => $this->reportIntegrityHints(),
        ], $this->filterOptions()));
    }

    public function delivery(Request $request): View|Response
    {
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);

        $deliveryQuery = Delivery::query()
            ->with(['customer', 'invoice', 'loadSheet'])
            ->whereBetween('created_at', [$dateFrom.' 00:00:00', $dateTo.' 23:59:59'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('salesperson_id'), fn ($q) => $q->whereHas('invoice', fn ($i) => $i->where('salesperson_id', $request->salesperson_id)));

        $this->applySearch($deliveryQuery, $request->input('search'), ['status'], [
            'customer' => ['name', 'code'],
            'invoice' => ['invoice_no'],
        ]);

        $deliveries = $deliveryQuery->latest()->get();

        $summary = $deliveries->groupBy('status')->map->count();

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf'], true)) {
            $headers = ['Date', 'Delivery ID', 'Customer', 'Invoice', 'Status'];
            $rows = $deliveries->map(fn (Delivery $d) => [
                optional($d->created_at)->format('Y-m-d'),
                $d->id,
                $d->customer?->name,
                $d->invoice?->invoice_no,
                $d->status,
            ])->all();
            $filename = 'deliveries-'.$dateFrom.'-to-'.$dateTo.'.'.$export;

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $rows)
                : ReportExporter::pdf($filename, 'Delivery Report', $headers, $rows, [
                    'Period' => "{$dateFrom} → {$dateTo}",
                    'Deliveries' => $deliveries->count(),
                ]);
        }

        return view('reporting.delivery', array_merge(
            compact('deliveries', 'summary', 'dateFrom', 'dateTo'),
            ['integrity' => $this->reportIntegrityHints()],
            $this->filterOptions()
        ));
    }

    public function pendingOrders(Request $request)
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $orders = Order::query()
            ->with(['customer', 'items.product', 'items.uom', 'salesperson'])
            ->whereIn('status', ['pending', 'approved'])
            ->when($dateFrom, fn ($q) => $q->whereDate('order_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('order_date', '<=', $dateTo))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('salesperson_id'), fn ($q) => $q->where('salesperson_id', $request->salesperson_id))
            ->when($request->filled('branch_id'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('branch_id', $request->branch_id)))
            ->when($request->filled('product_id') || $request->filled('brand_id') || $request->filled('category_id'), function ($q) use ($request) {
                $q->whereHas('items.product', function ($p) use ($request) {
                    $p->when($request->filled('product_id'), fn ($x) => $x->where('id', $request->product_id))
                        ->when($request->filled('brand_id'), fn ($x) => $x->where('brand_id', $request->brand_id))
                        ->when($request->filled('category_id'), fn ($x) => $x->where('category_id', $request->category_id));
                });
            })
            ->when($request->filled('fulfilment_mode'), fn ($q) => $q->where('fulfilment_mode', $request->fulfilment_mode))
            ->when($request->boolean('back_order_only'), fn ($q) => $q->where('back_order', true))
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderByDesc('order_date')
            ->get();

        $rows = $orders->map(function (Order $order) {
            $ordered = (float) $order->items->sum('quantity');
            $reserved = (float) $order->items->sum('reserved_qty');
            $delivered = (float) $order->items->sum('delivered_qty');
            $backOrder = (float) $order->items->sum('back_order_qty');

            return [
                'order' => $order,
                'ordered' => $ordered,
                'reserved' => $reserved,
                'delivered' => $delivered,
                'pending' => max(0, $ordered - $delivered),
                'back_order' => $backOrder,
            ];
        });

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf'], true)) {
            $headers = ['Order No', 'Order Date', 'Customer', 'Mode', 'Due', 'Ordered', 'Reserved', 'Delivered', 'Pending', 'Back Order'];
            $exportRows = $rows->map(fn ($r) => [
                $r['order']->order_no,
                optional($r['order']->order_date)->format('Y-m-d'),
                $r['order']->customer?->name,
                $r['order']->fulfilment_mode,
                optional($r['order']->due_date)->format('Y-m-d'),
                $r['ordered'], $r['reserved'], $r['delivered'], $r['pending'], $r['back_order'],
            ])->all();
            $filename = 'pending-orders-'.now()->format('Ymd-His').'.'.$export;

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $exportRows)
                : ReportExporter::pdf($filename, 'Pending Orders', $headers, $exportRows, ['Period' => trim(($dateFrom ?? '')." → ".($dateTo ?? ''), ' →')]);
        }

        return view('reporting.pending-orders', array_merge([
            'rows' => $rows,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ], $this->filterOptions()));
    }

    public function partyStatement(Request $request): View|Response
    {
        $customerId = $request->input('customer_id');
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);

        $entries = collect();
        $customer = null;
        $opening = 0.0;
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        $closing = 0.0;

        if ($customerId) {
            $customer = Customer::findOrFail($customerId);

            // Ensure any posted purchase invoices without a supplier_payable entry are synchronized
            PurchaseInvoice::query()
                ->where('supplier_id', $customerId)
                ->where('status', 'posted')
                ->whereDoesntHave('supplierPayable')
                ->each(fn (PurchaseInvoice $pi) => $pi->syncSupplierPayable());

            $rawEntries = collect();

            // 1. Posted Purchase Invoices for supplier
            $purchaseInvoices = PurchaseInvoice::query()
                ->where('supplier_id', $customerId)
                ->where('status', 'posted')
                ->get();

            foreach ($purchaseInvoices as $pi) {
                $txDate = $pi->invoice_date ? $pi->invoice_date->toDateString() : $pi->created_at->toDateString();
                $voucherNo = $pi->invoice_no ?? $pi->invoice_number ?? ($pi->supplier_invoice_no ?? "PI-{$pi->id}");
                $particulars = $pi->notes ?: "Purchase invoice {$voucherNo}";

                $rawEntries->push([
                    'id' => 'pi_'.$pi->id,
                    'sort_date' => $txDate,
                    'date' => $pi->invoice_date ?? $pi->created_at,
                    'voucher_number' => $voucherNo,
                    'voucher_url' => $this->partyLedgerDocumentUrl(
                        route('purchasing.invoices.show', $pi),
                        $customerId,
                        $dateFrom,
                        $dateTo
                    ),
                    'particulars' => $particulars,
                    'voucher_type' => 'Purchase Invoice',
                    'debit' => 0.0,
                    'credit' => (float) $pi->grand_total,
                ]);
            }

            // 2. Issued Sales Invoices (live from invoices — do not rely only on outstanding_ledger)
            $salesInvoices = Invoice::query()
                ->where('customer_id', $customerId)
                ->whereNotIn('status', ['draft', 'cancelled'])
                ->get();

            foreach ($salesInvoices as $si) {
                $txDate = $si->invoice_date ? $si->invoice_date->toDateString() : $si->created_at->toDateString();
                $voucherNo = $si->invoice_no ?? $si->invoice_number ?? "INV-{$si->id}";
                $particulars = $si->notes ?: "Sales invoice {$voucherNo}";

                $rawEntries->push([
                    'id' => 'si_'.$si->id,
                    'sort_date' => $txDate,
                    'date' => $si->invoice_date ?? $si->created_at,
                    'voucher_number' => $voucherNo,
                    'voucher_url' => $this->partyLedgerDocumentUrl(
                        route('invoices.show', $si),
                        $customerId,
                        $dateFrom,
                        $dateTo
                    ),
                    'particulars' => $particulars,
                    'voucher_type' => 'Sales Invoice',
                    'debit' => (float) $si->grand_total,
                    'credit' => 0.0,
                ]);
            }

            // 3. Non-invoice Supplier Payables (payments to supplier, debit notes, etc.)
            $otherPayables = SupplierPayable::query()
                ->where('supplier_id', $customerId)
                ->where('type', '!=', 'invoice')
                ->with('reference')
                ->get();

            foreach ($otherPayables as $sp) {
                $isOpening = in_array($sp->type, ['opening_balance', 'opening_balance_reversal'], true);
                $txDate = $isOpening
                    ? ($customer->opening_balance_date?->toDateString() ?? $sp->created_at->toDateString())
                    : $sp->created_at->toDateString();
                $voucherType = match ($sp->type) {
                    'payment' => 'Payment',
                    'debit_note' => 'Debit Note',
                    'credit_note' => 'Credit Note',
                    'opening_balance' => 'Opening Balance',
                    'opening_balance_reversal' => 'Opening Balance Reversal',
                    default => ucfirst(str_replace('_', ' ', $sp->type)),
                };
                $debit = (float) ($sp->debit > 0 ? $sp->debit : 0);
                $credit = (float) ($sp->credit > 0 ? $sp->credit : 0);
                if ($sp->type === 'payment' && $debit == 0 && $credit > 0) {
                    $debit = $credit;
                    $credit = 0;
                }

                $rawEntries->push([
                    'id' => 'sp_'.$sp->id,
                    'sort_date' => $txDate,
                    'date' => $isOpening ? ($customer->opening_balance_date ?? $sp->created_at) : $sp->created_at,
                    'voucher_number' => $isOpening ? ('OP-BAL-'.$customer->id) : ($sp->notes ?: "SP-{$sp->id}"),
                    'voucher_url' => $this->partyLedgerDocumentUrl(
                        $this->partyLedgerVoucherUrl($sp->type, $sp->reference),
                        $customerId,
                        $dateFrom,
                        $dateTo
                    ),
                    'particulars' => $sp->notes ?: $voucherType,
                    'voucher_type' => $voucherType,
                    'debit' => $debit,
                    'credit' => $credit,
                    'is_opening' => $isOpening,
                ]);
            }

            // 4. Outstanding Ledger Entries (receipts, credit notes, adjustments) — skip invoices (sourced above)
            $outstanding = OutstandingLedger::query()
                ->where('customer_id', $customerId)
                ->where('type', '!=', 'invoice')
                ->with('reference')
                ->get();

            foreach ($outstanding as $ol) {
                $isOpening = in_array($ol->type, ['opening_balance', 'opening_balance_reversal'], true);
                $ref = $ol->reference;
                $txDate = match (true) {
                    $isOpening => $customer->opening_balance_date?->toDateString() ?? $ol->created_at->toDateString(),
                    $ref instanceof Invoice => $ref->invoice_date?->toDateString() ?? $ol->created_at->toDateString(),
                    $ref instanceof Payment => $ref->paid_at?->toDateString() ?? $ol->created_at->toDateString(),
                    $ref instanceof \App\Domains\Payment\Models\CreditNote => $ref->credit_note_date?->toDateString() ?? $ol->created_at->toDateString(),
                    default => $ol->created_at->toDateString(),
                };

                $voucherNo = match (true) {
                    $isOpening => 'OP-BAL-'.$customer->id,
                    $ref instanceof Invoice => $ref->invoice_no ?? $ref->invoice_number ?? "INV-{$ref->id}",
                    $ref instanceof Payment => $ref->payment_no ?? "PAY-{$ref->id}",
                    $ref instanceof \App\Domains\Payment\Models\CreditNote => $ref->credit_note_no ?? "CN-{$ref->id}",
                    default => "LED-{$ol->id}",
                };

                $voucherType = match ($ol->type) {
                    'payment' => 'Payment',
                    'credit_note' => 'Credit Note',
                    'settlement' => 'Settlement',
                    'adjustment' => 'Adjustment',
                    'opening_balance' => 'Opening Balance',
                    'opening_balance_reversal' => 'Opening Balance Reversal',
                    default => ucfirst(str_replace('_', ' ', $ol->type)),
                };

                $rawEntries->push([
                    'id' => 'ol_'.$ol->id,
                    'sort_date' => $txDate,
                    'date' => $isOpening ? ($customer->opening_balance_date ?? $ol->created_at) : ($ref?->invoice_date ?? $ref?->paid_at ?? $ref?->credit_note_date ?? $ol->created_at),
                    'voucher_number' => $voucherNo,
                    'voucher_url' => $isOpening
                        ? null
                        : $this->partyLedgerDocumentUrl(
                            $this->partyLedgerVoucherUrl($ol->type, $ref),
                            $customerId,
                            $dateFrom,
                            $dateTo
                        ),
                    'particulars' => $ol->notes ?: "{$voucherType} {$voucherNo}",
                    'voucher_type' => $voucherType,
                    'debit' => (float) $ol->debit,
                    'credit' => (float) $ol->credit,
                    'is_opening' => $isOpening,
                ]);
            }

            // Chronological sort
            $rawEntries = $rawEntries->sortBy(fn ($item) => $item['sort_date'] . '_' . $item['id'])->values();

            $isSupplier = $customer->party_type === Customer::PARTY_TYPE_SUNDRY_CREDITORS
                || $customer->party_type === 'supplier'
                || ($customer->isSupplier() && ! $customer->isCustomerParty());

            $priorEntries = $rawEntries->filter(fn ($t) => $t['sort_date'] < $dateFrom || (! empty($t['is_opening']) && $t['sort_date'] <= $dateTo));
            $periodEntries = $rawEntries->filter(fn ($t) => empty($t['is_opening']) && $t['sort_date'] >= $dateFrom && $t['sort_date'] <= $dateTo);

            $opening = (float) $priorEntries->sum(fn ($t) => $isSupplier ? ($t['credit'] - $t['debit']) : ($t['debit'] - $t['credit']));
            $runningBalance = $opening;

            $entries = $periodEntries->map(function ($t) use (&$runningBalance, &$totalDebit, &$totalCredit, $isSupplier) {
                $debit = (float) $t['debit'];
                $credit = (float) $t['credit'];
                $totalDebit += $debit;
                $totalCredit += $credit;

                $runningBalance += $isSupplier ? ($credit - $debit) : ($debit - $credit);

                return (object) [
                    'id' => $t['id'],
                    'date' => $t['date'],
                    'created_at' => $t['date'],
                    'voucher_number' => $t['voucher_number'],
                    'voucher_url' => $t['voucher_url'] ?? null,
                    'particulars' => $t['particulars'],
                    'notes' => $t['particulars'],
                    'voucher_type' => $t['voucher_type'],
                    'type' => $t['voucher_type'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => $runningBalance,
                ];
            })->values();

            $closing = $runningBalance;

            $export = strtolower((string) $request->input('export'));
            if (in_array($export, ['csv', 'pdf'], true)) {
                $headers = ['Date', 'Voucher Number', 'Particulars', 'Voucher Type', 'Debit', 'Credit', 'Balance'];
                $exportRows = $entries->map(fn ($r) => [
                    $r->date instanceof \DateTimeInterface ? $r->date->format('d M Y') : (string) $r->date,
                    $r->voucher_number,
                    $r->particulars,
                    $r->voucher_type,
                    $r->debit > 0 ? number_format($r->debit, 2) : '',
                    $r->credit > 0 ? number_format($r->credit, 2) : '',
                    number_format($r->balance, 2),
                ])->all();
                $filename = 'party-ledger-'.($customer->code ?? $customer->id).'-'.now()->format('Ymd-His').'.'.$export;

                return $export === 'csv'
                    ? ReportExporter::csv($filename, $headers, $exportRows)
                    : ReportExporter::pdf($filename, 'Party Ledger: '.$customer->name, $headers, $exportRows, [
                        'Party' => $customer->name,
                        'Period' => trim(($dateFrom ?? '').' → '.($dateTo ?? ''), ' →'),
                        'Opening Balance' => number_format($opening, 2),
                        'Closing Balance' => number_format($closing, 2),
                    ]);
            }
        }

        $export = strtolower((string) $request->input('export'));
        if ($customer && in_array($export, ['csv', 'pdf'], true)) {
            $headers = ['Date', 'Type', 'Notes', 'Debit', 'Credit', 'Balance'];
            $rows = [[
                $dateFrom,
                'Opening',
                '',
                '',
                '',
                number_format($opening, 2, '.', ''),
            ]];
            foreach ($entries as $entry) {
                $rows[] = [
                    optional($entry->created_at)->format('Y-m-d'),
                    $entry->type,
                    $entry->notes,
                    number_format((float) $entry->debit, 2, '.', ''),
                    number_format((float) $entry->credit, 2, '.', ''),
                    number_format((float) $entry->balance, 2, '.', ''),
                ];
            }
            $filename = 'party-ledger-'.$customer->id.'-'.$dateFrom.'-to-'.$dateTo.'.'.$export;

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $rows)
                : ReportExporter::pdf($filename, 'Party Ledger — '.$customer->name, $headers, $rows, [
                    'Party' => $customer->name,
                    'Period' => "{$dateFrom} → {$dateTo}",
                ]);
        }

        return view('reporting.party-statement', array_merge([
            'customer' => $customer,
            'entries' => $entries,
            'opening' => $opening,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'closing' => $closing,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'integrity' => $this->reportIntegrityHints(),
        ], $this->filterOptions()));
    }

    public function salesmanOutstanding(Request $request): View|Response
    {
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);

        $invoices = Invoice::query()
            ->with(['customer', 'salesperson'])
            ->whereBetween('invoice_date', [$dateFrom, $dateTo])
            ->when($request->filled('salesperson_id'), fn ($q) => $q->where('salesperson_id', $request->salesperson_id))
            ->when($request->filled('branch_id'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('branch_id', $request->branch_id)))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->whereRaw('grand_total > paid_amount')
            ->orderBy('salesperson_id')
            ->orderBy('invoice_date')
            ->get()
            ->map(function (Invoice $invoice) {
                $outstanding = (float) $invoice->grand_total - (float) $invoice->paid_amount;
                $due = $invoice->due_date ? $invoice->due_date->copy() : $invoice->invoice_date->copy()->addDays((int) ($invoice->credit_days ?? 0));
                $overdueDays = max(0, now()->startOfDay()->diffInDays($due->startOfDay(), false) * -1);

                return [
                    'invoice' => $invoice,
                    'outstanding' => $outstanding,
                    'due_date' => $due,
                    'overdue_days' => $overdueDays,
                    'bucket' => $overdueDays <= 0 ? 'current' : ($overdueDays <= 30 ? '1-30' : ($overdueDays <= 60 ? '31-60' : ($overdueDays <= 90 ? '61-90' : '90+'))),
                ];
            });

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf'], true)) {
            $headers = ['Salesperson', 'Invoice', 'Date', 'Customer', 'Due', 'Overdue Days', 'Bucket', 'Outstanding'];
            $rows = $invoices->map(fn ($r) => [
                $r['invoice']->salesperson?->name ?: 'Unassigned',
                $r['invoice']->invoice_no,
                optional($r['invoice']->invoice_date)->format('Y-m-d'),
                $r['invoice']->customer?->name,
                optional($r['due_date'])->format('Y-m-d'),
                $r['overdue_days'],
                $r['bucket'],
                number_format((float) $r['outstanding'], 2, '.', ''),
            ])->all();
            $filename = 'salesman-outstanding-'.$dateFrom.'-to-'.$dateTo.'.'.$export;

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $rows)
                : ReportExporter::pdf($filename, 'Salesman Outstanding', $headers, $rows, [
                    'Period' => "{$dateFrom} → {$dateTo}",
                    'Total' => '₹ '.dms_format_total($invoices->sum('outstanding')),
                ]);
        }

        return view('reporting.salesman-outstanding', array_merge([
            'rows' => $invoices,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'integrity' => $this->reportIntegrityHints(),
        ], $this->filterOptions()));
    }

    public function stockLedger(Request $request): View|Response
    {
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);

        $query = StockMovement::query()
            ->with(['product', 'uom', 'warehouse'])
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->product_id))
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->filled('brand_id') || $request->filled('category_id'), function ($q) use ($request) {
                $q->whereHas('product', function ($p) use ($request) {
                    $p->when($request->filled('brand_id'), fn ($x) => $x->where('brand_id', $request->brand_id))
                        ->when($request->filled('category_id'), fn ($x) => $x->where('category_id', $request->category_id));
                });
            });

        $this->applySearch($query, $request->input('search'), [
            'type',
            'notes',
        ], [
            'product' => ['name', 'sku'],
            'warehouse' => ['name'],
        ]);

        [$sort, $direction] = $this->applySorting(
            $query,
            $request,
            [
                'created_at' => 'created_at',
                'when' => 'created_at',
                'product' => function ($q, $dir) {
                    $q->leftJoin('products as sm_products', 'stock_movements.product_id', '=', 'sm_products.id')
                        ->orderBy('sm_products.name', $dir)
                        ->select('stock_movements.*');
                },
                'type' => 'type',
                'quantity' => 'quantity',
                'qty' => 'quantity',
                'balance_after' => 'balance_after',
                'balance' => 'balance_after',
                'notes' => 'notes',
            ],
            'created_at',
            'desc'
        );

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf'], true)) {
            $all = (clone $query)->limit(5000)->get();
            $headers = ['Date', 'Product', 'Warehouse', 'Type', 'Qty', 'Balance After', 'Notes'];
            $rows = $all->map(fn (StockMovement $m) => [
                optional($m->created_at)->format('Y-m-d H:i'),
                $m->product?->name,
                $m->warehouse?->name,
                $m->type === 'opening' ? 'Opening Stock' : $m->type,
                number_format((float) $m->quantity, 3, '.', ''),
                number_format((float) $m->balance_after, 3, '.', ''),
                $m->notes,
            ])->all();
            $filename = 'stock-ledger-'.$dateFrom.'-to-'.$dateTo.'.'.$export;

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $rows)
                : ReportExporter::pdf($filename, 'Stock Ledger', $headers, $rows, ['Period' => "{$dateFrom} → {$dateTo}"]);
        }

        $movements = $query->paginate(50)->withQueryString();

        return view('reporting.stock-ledger', array_merge([
            'movements' => $movements,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'sort' => $sort,
            'direction' => $direction,
        ], $this->filterOptions()));
    }

    public function purchaseRegister(Request $request): View|Response
    {
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);
        $docType = strtolower((string) $request->input('doc_type', 'all'));
        if (! in_array($docType, ['all', 'purchase_invoice', 'purchase_order'], true)) {
            $docType = 'all';
        }

        $sort = $request->input('sort', 'invoice_date');
        $direction = $request->input('direction', 'desc') === 'asc' ? 'asc' : 'desc';
        $allowedSorts = ['invoice_no', 'invoice_date', 'supplier', 'grand_total', 'total', 'status', 'doc_type', 'type'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'invoice_date';
        }

        $rows = collect();

        if (in_array($docType, ['all', 'purchase_invoice'], true)) {
            $query = PurchaseInvoice::query()
                ->with(['items.product', 'supplier', 'warehouse'])
                ->whereBetween('invoice_date', [$dateFrom, $dateTo])
                ->where('status', '!=', 'cancelled')
                ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->supplier_id))
                ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
                ->when($request->filled('product_id') || $request->filled('brand_id') || $request->filled('category_id'), function ($q) use ($request) {
                    $q->whereHas('items.product', function ($p) use ($request) {
                        $p->when($request->filled('product_id'), fn ($x) => $x->where('id', $request->product_id))
                            ->when($request->filled('brand_id'), fn ($x) => $x->where('brand_id', $request->brand_id))
                            ->when($request->filled('category_id'), fn ($x) => $x->where('category_id', $request->category_id));
                    });
                });

            $this->applySearch($query, $request->input('search'), [
                'invoice_no',
                'supplier_invoice_no',
                'status',
                'notes',
            ], [
                'supplier' => ['name', 'phone'],
            ]);

            $legacy = Purchase::query()
                ->with(['items.product', 'supplierParty', 'warehouse'])
                ->whereBetween('purchase_date', [$dateFrom, $dateTo])
                ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_party_id', $request->supplier_id))
                ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
                ->when($request->filled('product_id') || $request->filled('brand_id') || $request->filled('category_id'), function ($q) use ($request) {
                    $q->whereHas('items.product', function ($p) use ($request) {
                        $p->when($request->filled('product_id'), fn ($x) => $x->where('id', $request->product_id))
                            ->when($request->filled('brand_id'), fn ($x) => $x->where('brand_id', $request->brand_id))
                            ->when($request->filled('category_id'), fn ($x) => $x->where('category_id', $request->category_id));
                    });
                });

            $this->applySearch($legacy, $request->input('search'), [
                'purchase_no',
                'supplier_name',
                'status',
                'notes',
            ], [
                'supplierParty' => ['name', 'phone'],
            ]);

            $rows = $rows
                ->concat($query->get()->map(fn (PurchaseInvoice $invoice) => (object) [
                    'doc_type' => 'purchase_invoice',
                    'doc_type_label' => 'Purchase Invoice',
                    'invoice_no' => $invoice->invoice_no,
                    'invoice_date' => $invoice->invoice_date,
                    'supplier_id' => $invoice->supplier_id,
                    'supplier' => (object) [
                        'id' => $invoice->supplier_id,
                        'name' => $invoice->supplier?->name,
                    ],
                    'warehouse' => $invoice->warehouse?->name,
                    'grand_total' => $invoice->grand_total,
                    'status' => $invoice->status,
                    'url' => route('purchasing.invoices.show', $invoice),
                ]))
                ->concat($legacy->get()->map(fn (Purchase $purchase) => (object) [
                    'doc_type' => 'purchase_invoice',
                    'doc_type_label' => 'Purchase',
                    'invoice_no' => $purchase->purchase_no,
                    'invoice_date' => $purchase->purchase_date,
                    'supplier_id' => $purchase->supplier_party_id,
                    'supplier' => (object) [
                        'id' => $purchase->supplier_party_id,
                        'name' => $purchase->supplierParty?->name ?? $purchase->supplier_name,
                    ],
                    'warehouse' => $purchase->warehouse?->name,
                    'grand_total' => $purchase->grand_total,
                    'status' => $purchase->status,
                    'url' => null,
                ]));
        }

        if (in_array($docType, ['all', 'purchase_order'], true)) {
            $orderQuery = PurchaseOrder::query()
                ->with(['supplier', 'warehouse', 'branch'])
                ->whereDate('po_date', '>=', $dateFrom)
                ->whereDate('po_date', '<=', $dateTo)
                ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->supplier_id))
                ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
                ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));

            $this->applySearch($orderQuery, $request->input('search'), ['po_no', 'status'], [
                'supplier' => ['name', 'code', 'phone'],
                'warehouse' => ['name'],
            ]);

            $rows = $rows->concat($orderQuery->get()->map(fn (PurchaseOrder $order) => (object) [
                'doc_type' => 'purchase_order',
                'doc_type_label' => 'Purchase Order',
                'invoice_no' => $order->po_no,
                'invoice_date' => $order->po_date,
                'supplier_id' => $order->supplier_id,
                'supplier' => (object) [
                    'id' => $order->supplier_id,
                    'name' => $order->supplier?->name,
                ],
                'warehouse' => $order->warehouse?->name,
                'grand_total' => $order->grand_total,
                'status' => $order->status,
                'url' => route('purchasing.orders.show', $order),
            ]));
        }

        $rows = $rows->sort(function ($a, $b) use ($sort, $direction) {
            if (in_array($sort, ['invoice_no', 'purchase_no'], true)) {
                $cmp = strnatcasecmp((string) ($a->invoice_no ?? ''), (string) ($b->invoice_no ?? ''));

                return $direction === 'asc' ? $cmp : -$cmp;
            }

            $left = $this->purchaseRegisterSortValue($a, $sort);
            $right = $this->purchaseRegisterSortValue($b, $sort);

            if ($left == $right) {
                return 0;
            }

            $cmp = $left <=> $right;

            return $direction === 'asc' ? $cmp : -$cmp;
        })->values();

        $summary = [
            'count' => $rows->count(),
            'total' => dms_round_total($rows->sum(fn ($row) => (float) ($row->grand_total ?? 0))),
            'purchase_invoice_count' => $rows->where('doc_type', 'purchase_invoice')->count(),
            'purchase_order_count' => $rows->where('doc_type', 'purchase_order')->count(),
        ];

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf'], true)) {
            $headers = ['Type', 'Date', 'Doc No', 'Supplier', 'Warehouse', 'Grand Total', 'Status'];
            $exportRows = $rows->map(fn ($row) => [
                $row->doc_type_label ?? '',
                optional($row->invoice_date)->format('Y-m-d'),
                $row->invoice_no,
                $row->supplier->name ?? '',
                $row->warehouse ?? '',
                dms_format_total($row->grand_total),
                $row->status,
            ])->all();
            $filename = 'purchase-register-'.$dateFrom.'-to-'.$dateTo.'.'.$export;

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $exportRows)
                : ReportExporter::pdf($filename, 'Purchase Register', $headers, $exportRows, [
                    'Period' => "{$dateFrom} → {$dateTo}",
                    'Rows' => $summary['count'],
                    'Grand Total' => '₹ '.dms_format_total($summary['total']),
                ]);
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $purchases = new LengthAwarePaginator(
            $rows->forPage($page, 30)->values(),
            $rows->count(),
            30,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('reporting.purchase-register', array_merge(
            compact('purchases', 'dateFrom', 'dateTo', 'sort', 'direction', 'docType', 'summary'),
            $this->filterOptions()
        ));
    }

    public function margin(Request $request): View|Response
    {
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);

        $invoices = Invoice::query()
            ->with(['customer', 'items.product', 'deal.expenses', 'salesperson'])
            ->whereBetween('invoice_date', [$dateFrom, $dateTo])
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('salesperson_id'), fn ($q) => $q->where('salesperson_id', $request->salesperson_id))
            ->when($request->filled('product_id') || $request->filled('brand_id') || $request->filled('category_id'), function ($q) use ($request) {
                $q->whereHas('items.product', function ($p) use ($request) {
                    $p->when($request->filled('product_id'), fn ($x) => $x->where('id', $request->product_id))
                        ->when($request->filled('brand_id'), fn ($x) => $x->where('brand_id', $request->brand_id))
                        ->when($request->filled('category_id'), fn ($x) => $x->where('category_id', $request->category_id));
                });
            })
            ->latest('invoice_date')
            ->get()
            ->map(function (Invoice $invoice) {
                $sale = (float) $invoice->grand_total;
                $cost = (float) $invoice->items->sum(function ($item) {
                    return (float) $item->quantity * (float) ($item->product?->purchase_price ?? 0);
                });
                $dealExpense = (float) ($invoice->deal?->expenses?->where('status', 'approved')->sum('amount') ?? 0);
                $gross = $sale - $cost;
                $net = $gross - $dealExpense;

                return [
                    'invoice' => $invoice,
                    'sale' => $sale,
                    'cost' => $cost,
                    'deal_expense' => $dealExpense,
                    'gross' => $gross,
                    'net' => $net,
                    'gross_pct' => $sale > 0 ? round(($gross / $sale) * 100, 2) : 0,
                    'net_pct' => $sale > 0 ? round(($net / $sale) * 100, 2) : 0,
                ];
            });

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf'], true)) {
            $headers = ['Date', 'Invoice', 'Customer', 'Sale', 'Cost', 'Deal Expense', 'Gross', 'Gross %', 'Net', 'Net %'];
            $rows = $invoices->map(fn ($r) => [
                optional($r['invoice']->invoice_date)->format('Y-m-d'),
                $r['invoice']->invoice_no,
                $r['invoice']->customer?->name,
                number_format((float) $r['sale'], 2, '.', ''),
                number_format((float) $r['cost'], 2, '.', ''),
                number_format((float) $r['deal_expense'], 2, '.', ''),
                number_format((float) $r['gross'], 2, '.', ''),
                $r['gross_pct'],
                number_format((float) $r['net'], 2, '.', ''),
                $r['net_pct'],
            ])->all();
            $filename = 'margin-'.$dateFrom.'-to-'.$dateTo.'.'.$export;

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $rows)
                : ReportExporter::pdf($filename, 'Margin Analysis', $headers, $rows, ['Period' => "{$dateFrom} → {$dateTo}"]);
        }

        return view('reporting.margin', array_merge([
            'rows' => $invoices,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'integrity' => $this->reportIntegrityHints(),
        ], $this->filterOptions()));
    }

    public function aging(Request $request)
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $rows = Invoice::query()
            ->with(['customer', 'salesperson'])
            ->whereRaw('grand_total > paid_amount')
            ->when($dateFrom, fn ($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoice_date', '<=', $dateTo))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('salesperson_id'), fn ($q) => $q->where('salesperson_id', $request->salesperson_id))
            ->when($request->filled('branch_id'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('branch_id', $request->branch_id)))
            ->orderBy('invoice_date')
            ->get()
            ->map(function (Invoice $invoice) {
                $outstanding = (float) $invoice->grand_total - (float) $invoice->paid_amount;
                $due = $invoice->due_date ? $invoice->due_date->copy() : $invoice->invoice_date->copy()->addDays((int) ($invoice->credit_days ?? 0));
                $overdueDays = max(0, now()->startOfDay()->diffInDays($due->copy()->startOfDay(), false) * -1);
                $bucket = $overdueDays <= 0 ? 'Current' : ($overdueDays <= 30 ? '1-30' : ($overdueDays <= 60 ? '31-60' : ($overdueDays <= 90 ? '61-90' : ($overdueDays <= 180 ? '91-180' : '180+'))));

                return compact('invoice', 'outstanding', 'due', 'overdueDays', 'bucket') + [
                    'due_date' => $due,
                    'overdue_days' => $overdueDays,
                ];
            })
            ->groupBy('bucket');

        $export = strtolower((string) $request->input('export'));
        if (in_array($export, ['csv', 'pdf'], true)) {
            $headers = ['Bucket', 'Customer', 'Invoice', 'Due Date', 'Overdue Days', 'Outstanding'];
            $exportRows = [];
            foreach ($rows as $bucket => $bucketRows) {
                foreach ($bucketRows as $r) {
                    $exportRows[] = [
                        $bucket,
                        $r['invoice']->customer?->name,
                        $r['invoice']->invoice_no,
                        $r['due_date']->format('Y-m-d'),
                        $r['overdue_days'],
                        number_format((float) $r['outstanding'], 2, '.', ''),
                    ];
                }
            }
            $filename = 'aging-'.now()->format('Ymd-His').'.'.$export;

            return $export === 'csv'
                ? ReportExporter::csv($filename, $headers, $exportRows)
                : ReportExporter::pdf($filename, 'Outstanding Aging', $headers, $exportRows, ['Generated' => now()->format('d M Y H:i')]);
        }

        return view('reporting.aging', array_merge([
            'groups' => $rows,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ], $this->filterOptions()));
    }

    protected function purchaseRegisterSortValue(object $row, string $sort): mixed
    {
        return match ($sort) {
            'invoice_no', 'purchase_no' => mb_strtolower((string) ($row->invoice_no ?? '')),
            'supplier' => mb_strtolower((string) ($row->supplier->name ?? '')),
            'grand_total', 'total' => (float) ($row->grand_total ?? 0),
            'status' => mb_strtolower((string) ($row->status ?? '')),
            'doc_type', 'type' => mb_strtolower((string) ($row->doc_type_label ?? $row->doc_type ?? '')),
            default => $this->purchaseRegisterDateSortKey($row->invoice_date ?? null),
        };
    }

    protected function purchaseRegisterDateSortKey(mixed $date): int
    {
        if ($date instanceof \Carbon\CarbonInterface) {
            return $date->getTimestamp();
        }

        if (is_string($date) && $date !== '') {
            try {
                return \Carbon\Carbon::parse($date)->getTimestamp();
            } catch (\Throwable) {
                return 0;
            }
        }

        return 0;
    }

    /**
     * Honor explicit date filters; otherwise use the active (is_current) financial year
     * so the global Period switcher drives every report.
     *
     * @return array{0:string,1:string}
     */
    protected function resolveDateRange(Request $request): array
    {
        if ($request->filled('date_from') || $request->filled('date_to')) {
            $fallback = $this->defaultDateRange($request);

            return [
                $request->input('date_from', $fallback[0]),
                $request->input('date_to', $fallback[1]),
            ];
        }

        return $this->defaultDateRange($request);
    }

    /**
     * @return array{0:string,1:string}
     */
    protected function defaultDateRange(?Request $request = null): array
    {
        $request ??= request();
        $companyId = auth()->user()?->company_id;
        $fyQuery = FinancialYear::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId));

        $fy = null;
        if ($request->filled('fy_id')) {
            $fy = (clone $fyQuery)->whereKey((int) $request->input('fy_id'))->first();
        }
        $fy ??= (clone $fyQuery)->where('is_current', true)->first()
            ?? (clone $fyQuery)->orderByDesc('starts_on')->first();

        if ($fy?->starts_on && $fy?->ends_on) {
            return [
                Carbon::parse($fy->starts_on)->toDateString(),
                Carbon::parse($fy->ends_on)->toDateString(),
            ];
        }

        $latestInvoice = Invoice::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->whereNotNull('invoice_date')
            ->max('invoice_date');

        if ($latestInvoice) {
            $d = Carbon::parse($latestInvoice);

            return [$d->copy()->startOfMonth()->toDateString(), $d->toDateString()];
        }

        return [now()->startOfMonth()->toDateString(), now()->toDateString()];
    }

    /**
     * Lightweight integrity hints so empty/wrong reports are diagnosable.
     *
     * @return list<string>
     */
    protected function reportIntegrityHints(): array
    {
        $hints = [];

        try {
            // Only warn on receivable reports — this is unrelated to Purchase Register.
            if (request()->routeIs([
                'reports.outstanding',
                'reports.party-statement',
                'reports.salesman-outstanding',
                'reports.aging',
            ])) {
                $issuedIds = Invoice::query()
                    ->whereNotIn('status', ['draft', 'cancelled'])
                    ->pluck('id');
                $withLedgerIds = OutstandingLedger::query()
                    ->where('reference_type', Invoice::class)
                    ->whereIn('reference_id', $issuedIds)
                    ->distinct()
                    ->pluck('reference_id');
                $missingOd = max(0, $issuedIds->count() - $withLedgerIds->count());
                if ($missingOd > 0) {
                    $hints[] = "{$missingOd} issued invoice(s) have no Outstanding Ledger row — Party Ledger / Outstanding may understate balances.";
                }
            }
        } catch (\Throwable) {
            // ignore schema differences
        }

        try {
            if (Schema::hasTable('sync_entity_links') && Schema::hasTable('invoices')) {
                $invoiceCount = Invoice::query()->whereNotIn('status', ['draft', 'cancelled'])->count();
                $linked = (int) DB::table('sync_entity_links')->where('entity_key', 'sales_invoice')->count();
                $gap = max(0, $invoiceCount - $linked);
                if ($gap > 0 && $invoiceCount > 0) {
                    $hints[] = "{$gap} sales invoice(s) may be missing Books sync links — Day Book figures can disagree with Sales Register.";
                }
            }
        } catch (\Throwable) {
            // ignore
        }

        try {
            $quoteCount = Quotation::query()->count();
            if ($quoteCount === 0) {
                $hints[] = 'No DMS quotations yet — Quotation Register stays empty until you create quotations in Sales or import Quotation vouchers from Tally.';
            }
        } catch (\Throwable) {
            // ignore
        }

        try {
            if (Schema::hasTable('acct_stock_godown_openings') && StockLevel::query()->doesntExist()) {
                $openings = (int) DB::table('acct_stock_godown_openings')->count();
                if ($openings > 0) {
                    $hints[] = "{$openings} Books stock opening row(s) are not mirrored into DMS stock levels yet — open Stock Report once or run php artisan dms:backfill-stock-levels.";
                }
            }
        } catch (\Throwable) {
            // ignore
        }

        return $hints;
    }

    /**
     * Append a return_url so document show pages can send the user back to this ledger.
     */
    protected function partyLedgerDocumentUrl(?string $documentUrl, int|string $customerId, string $dateFrom, string $dateTo): ?string
    {
        if (! $documentUrl) {
            return null;
        }

        $returnUrl = route('reports.party-statement', array_filter([
            'customer_id' => $customerId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'search' => request('search'),
        ], fn ($v) => $v !== null && $v !== ''));

        $separator = str_contains($documentUrl, '?') ? '&' : '?';

        return $documentUrl.$separator.http_build_query(['return_url' => $returnUrl]);
    }

    /**
     * Resolve a show-page URL for a party-ledger voucher reference.
     */
    protected function partyLedgerVoucherUrl(?string $type, mixed $reference): ?string
    {
        if (! $reference || ! is_object($reference) || ! method_exists($reference, 'getKey')) {
            return null;
        }

        try {
            if ($reference instanceof Invoice) {
                return route('invoices.show', $reference);
            }
            if ($reference instanceof PurchaseInvoice) {
                return route('purchasing.invoices.show', $reference);
            }
            if ($reference instanceof Payment) {
                return route('payments.show', $reference);
            }
            if ($reference instanceof \App\Domains\Payment\Models\CreditNote) {
                return route('credit-notes.show', $reference);
            }
            if ($reference instanceof \App\Domains\Purchasing\Models\DebitNote) {
                return route('purchasing.debit-notes.show', $reference);
            }
            if ($reference instanceof \App\Domains\Purchasing\Models\SupplierPayment) {
                return route('purchasing.supplier-payments.show', $reference);
            }

            return match ($type) {
                'payment' => \Illuminate\Support\Facades\Route::has('payments.show')
                    ? route('payments.show', $reference->getKey())
                    : null,
                'credit_note' => \Illuminate\Support\Facades\Route::has('credit-notes.show')
                    ? route('credit-notes.show', $reference->getKey())
                    : null,
                'debit_note' => \Illuminate\Support\Facades\Route::has('purchasing.debit-notes.show')
                    ? route('purchasing.debit-notes.show', $reference->getKey())
                    : null,
                default => null,
            };
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Shared SRS filter option lists for report views.
     *
     * @return array<string, mixed>
     */
    protected function filterOptions(): array
    {
        $salespeople = \App\Http\Controllers\Sales\InvoiceController::getSalespersons();
        $existingSalespersonIds = Invoice::whereNotNull('salesperson_id')->distinct()->pluck('salesperson_id');
        $missing = User::whereIn('id', $existingSalespersonIds)->whereNotIn('id', $salespeople->pluck('id'))->get();
        if ($missing->isNotEmpty()) {
            $salespeople = $salespeople->concat($missing)->sortBy('name')->values();
        }

        return [
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Customer::query()
                ->where('is_active', true)
                ->whereIn('party_type', [Customer::PARTY_TYPE_SUNDRY_CREDITORS, 'supplier', Customer::PARTY_TYPE_BOTH])
                ->orderBy('name')
                ->get(),
            'salespeople' => $salespeople,
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'products' => Product::where('is_active', true)->orderBy('name')->limit(500)->get(),
        ];
    }
}
