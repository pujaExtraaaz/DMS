<?php

namespace App\Http\Controllers\Payment;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Master\Services\GstTaxCalculationService;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Services\FinancialYearService;
use App\Domains\Payment\Models\CreditNote;
use App\Domains\Payment\Services\CreditNoteService;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Services\GstComplianceService;
use App\Http\Controllers\Controller;
use App\Support\DocumentExporter;
use App\Support\Traits\SortableAndSearchable;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class CreditNoteController extends Controller
{
    use SortableAndSearchable;

    public function __construct(
        protected CreditNoteService $creditNoteService,
        protected FinancialYearService $financialYearService,
    ) {}

    public function index(Request $request): View
    {
        $query = CreditNote::query()
            ->with(['customer', 'invoice'])
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('reason'), fn ($q) => $q->where('reason', $request->reason))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('credit_note_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('credit_note_date', '<=', $request->date_to));

        $this->applySearch(
            $query,
            $request->input('search'),
            ['credit_note_no', 'reason', 'status', 'notes'],
            ['customer' => ['name'], 'invoice' => ['invoice_no']]
        );

        $allowedSorts = [
            'credit_note_no' => 'credit_note_no',
            'reason' => 'reason',
            'status' => 'status',
            'grand_total' => 'grand_total',
            'credit_note_date' => 'credit_note_date',
            'customer' => function ($q, $dir) {
                $q->join('customers', 'credit_notes.customer_id', '=', 'customers.id')
                  ->orderBy('customers.name', $dir)
                  ->select('credit_notes.*');
            },
        ];

        $sortData = $this->applySorting(
            $query,
            $request,
            $allowedSorts,
            defaultSort: 'credit_note_date',
            defaultDirection: 'desc'
        );

        $items = $query->paginate(15)->withQueryString();

        return view('payments.credit-notes.index', [
            'items' => $items,
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'filters' => $request->only(['search', 'customer_id', 'status', 'reason', 'date_from', 'date_to']),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function create(Request $request): View
    {
        $selectedCustomerId = $request->old('customer_id', $request->input('customer_id'));
        $selectedInvoiceId = $request->old('invoice_id', $request->input('invoice_id'));

        if (! $selectedCustomerId && $selectedInvoiceId) {
            $selectedCustomerId = Invoice::query()->whereKey($selectedInvoiceId)->value('customer_id');
        }

        $invoices = $selectedCustomerId
            ? $this->eligibleInvoicesForCustomer((int) $selectedCustomerId, $request->user()?->company_id)
                ->map(fn (Invoice $inv) => $this->formatInvoiceOption($inv))
                ->values()
                ->all()
            : [];

        $initialLines = [];
        if ($selectedInvoiceId) {
            $selectedInvoice = Invoice::query()
                ->with(['items.product.baseUom', 'items.product.alternateUom', 'items.product.productUoms.uom', 'items.uom'])
                ->find($selectedInvoiceId);
            if ($selectedInvoice && (! $selectedCustomerId || (int) $selectedInvoice->customer_id === (int) $selectedCustomerId)) {
                $initialLines = $this->buildInvoiceItemLines($selectedInvoice);
            }
        }

        $products = Product::query()
            ->with(['baseUom', 'alternateUom', 'productUoms.uom'])
            ->where('is_active', true)
            ->where('is_hidden', false)
            ->orderBy('name')
            ->get();

        $productUomsMap = $products->mapWithKeys(
            fn (Product $p) => [(string) $p->id => $this->formatProductUomPayload($p)]
        )->all();

        $company = Company::find($request->user()?->company_id) ?? Company::resolveCurrent() ?? Company::first();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $customerTaxMeta = $customers->mapWithKeys(fn (Customer $c) => [
            (string) $c->id => [
                'tax_type' => $this->resolveTaxTypeForCustomer($c, $company),
                'state' => trim((string) ($c->shipping_state ?: ($c->state ?: ''))),
                'gstin' => trim((string) ($c->gstin ?: '')),
            ],
        ])->all();

        $defaultTaxType = 'intra';
        if ($selectedInvoiceId && isset($selectedInvoice)) {
            $defaultTaxType = $this->resolveTaxTypeForInvoice($selectedInvoice, $company);
        } elseif ($selectedCustomerId && isset($customerTaxMeta[(string) $selectedCustomerId])) {
            $defaultTaxType = $customerTaxMeta[(string) $selectedCustomerId]['tax_type'];
        }

        return view('payments.credit-notes.form', [
            'item' => new CreditNote([
                'credit_note_date' => now()->toDateString(),
                'customer_id' => $selectedCustomerId,
                'invoice_id' => $selectedInvoiceId,
                'reason' => 'return',
            ]),
            'customers' => $customers,
            'customerTaxMeta' => $customerTaxMeta,
            'defaultTaxType' => old('tax_type', $defaultTaxType),
            'invoices' => $invoices,
            'initialLines' => $initialLines,
            'products' => $products,
            'productUomsMap' => $productUomsMap,
            'uoms' => Uom::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function productUoms(Product $product): JsonResponse
    {
        $product->load(['baseUom', 'alternateUom', 'productUoms.uom']);

        return response()->json($this->formatProductUomPayload($product));
    }

    public function invoiceDetails(Request $request, Invoice $invoice): JsonResponse
    {
        $companyId = $request->user()?->company_id;
        if ($companyId && $invoice->company_id && (int) $invoice->company_id !== (int) $companyId) {
            return response()->json(['message' => 'Invoice does not belong to your company.'], 403);
        }

        if (in_array(strtolower((string) $invoice->status), ['cancelled', 'canceled'], true)) {
            return response()->json(['message' => 'Cancelled invoices cannot be credited.'], 422);
        }

        $invoice->load(['items.product.baseUom', 'items.product.alternateUom', 'items.product.productUoms.uom', 'items.uom', 'customer']);
        $company = Company::find($invoice->company_id ?? $companyId) ?? Company::resolveCurrent() ?? Company::first();

        return response()->json([
            'invoice' => [
                'id' => (string) $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'customer_id' => (string) $invoice->customer_id,
                'invoice_date' => $invoice->invoice_date?->format('Y-m-d'),
                'grand_total' => (float) $invoice->grand_total,
                'tax_type' => $this->resolveTaxTypeForInvoice($invoice, $company),
            ],
            'items' => $this->buildInvoiceItemLines($invoice),
        ]);
    }

    public function customerInvoices(Request $request, Customer $customer): JsonResponse
    {
        $search = trim((string) $request->input('q', ''));
        $companyId = $request->user()?->company_id;

        $invoices = $this->eligibleInvoicesForCustomer($customer->id, $companyId, $search)
            ->map(fn (Invoice $inv) => $this->formatInvoiceOption($inv))
            ->values();

        return response()->json([
            'invoices' => $invoices,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'invoice_id' => 'nullable|exists:invoices,id',
            'credit_note_date' => 'required|date',
            'reason' => 'required|in:return,price,scheme,damage,settlement,interest_reversal,other',
            'tax_type' => 'nullable|in:intra,inter',
            'affects_stock' => 'nullable|boolean',
            'notes' => 'nullable|string',
            'terms_and_conditions' => 'nullable|string',
            'round_off' => 'nullable|numeric',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.uom_id' => 'nullable|exists:uoms,id',
            'items.*.hsn_code' => 'nullable|string|max:20',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.tax_amount' => 'nullable|numeric|min:0',
            'items.*.description' => 'nullable|string',
        ]);

        if (! empty($validated['invoice_id'])) {
            $linkedInvoice = Invoice::query()->with('items')->findOrFail($validated['invoice_id']);
            if ((int) $linkedInvoice->customer_id !== (int) $validated['customer_id']) {
                throw ValidationException::withMessages([
                    'invoice_id' => 'Selected Invoice does not belong to the chosen Customer.',
                ]);
            }
            if (in_array(strtolower((string) $linkedInvoice->status), ['cancelled', 'canceled'], true)) {
                throw ValidationException::withMessages([
                    'invoice_id' => 'Cancelled Invoices cannot be linked to a Credit Note.',
                ]);
            }

            $eligibleLines = collect($this->buildInvoiceItemLines($linkedInvoice));
            foreach ($validated['items'] as $idx => $submittedItem) {
                $pid = $submittedItem['product_id'] ?? null;
                $qty = (float) ($submittedItem['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                if ($pid) {
                    $matchingRemaining = $eligibleLines
                        ->where('product_id', (string) $pid)
                        ->sum('remaining_qty');
                    if ($matchingRemaining > 0 || $eligibleLines->where('product_id', (string) $pid)->isNotEmpty()) {
                        if ($qty > $matchingRemaining + 0.0001) {
                            throw ValidationException::withMessages([
                                "items.{$idx}.quantity" => "Credit quantity ({$qty}) exceeds remaining credit-eligible quantity ({$matchingRemaining}) for this invoice item.",
                            ]);
                        }
                    }
                }
            }
        }

        // Validate UOM belongs to selected product (and product has a configured UOM)
        $productIds = collect($validated['items'])->pluck('product_id')->filter()->unique()->values();
        if ($productIds->isNotEmpty()) {
            $productsById = Product::query()
                ->with(['baseUom', 'alternateUom', 'productUoms.uom'])
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

            foreach ($validated['items'] as $idx => $submittedItem) {
                $pid = $submittedItem['product_id'] ?? null;
                if (! $pid) {
                    continue;
                }
                /** @var Product|null $product */
                $product = $productsById->get((int) $pid);
                if (! $product) {
                    continue;
                }
                $allowedUoms = $product->getAllowedUoms();
                if ($allowedUoms->isEmpty()) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.uom_id" => "Product '{$product->name}' has no configured UOM. Please configure a Base UOM in Product Master.",
                    ]);
                }
                $uomId = $submittedItem['uom_id'] ?? null;
                if (! $uomId) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.uom_id" => "UOM is required for product '{$product->name}'.",
                    ]);
                }
                if (! $product->isAllowedUom($uomId)) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.uom_id" => "Selected UOM is not configured for product '{$product->name}'.",
                    ]);
                }
            }
        }

        // FY lock
        $this->financialYearService->assertOpen($validated['credit_note_date']);

        $validated['affects_stock'] = $request->boolean('affects_stock');
        $creditNote = $this->creditNoteService->create($validated, $request->user());

        return $this->flashSuccess('Credit note created.', 'credit-notes.show', ['credit_note' => $creditNote]);
    }

    public function show(Request $request, CreditNote $credit_note): View
    {
        $credit_note->load(['customer', 'invoice', 'items.product', 'items.uom', 'approver']);

        $returnUrl = $this->safeInternalReturnUrl($request->query('return_url'));
        $backUrl = $returnUrl ?: route('credit-notes.index');
        $backLabel = ($returnUrl && str_contains($returnUrl, '/reports/party-statement'))
            ? 'Back to Party Ledger'
            : 'Back';

        return view('payments.credit-notes.show', [
            'item' => $credit_note,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ]);
    }

    protected function safeInternalReturnUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $url = trim($url);
        if ($url === '' || str_starts_with($url, '//')) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return $url;
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl !== '' && str_starts_with($url, $appUrl)) {
            return $url;
        }

        return null;
    }

    public function preview(Request $request, CreditNote $credit_note): View
    {
        $data = $this->buildPrintViewData(
            $credit_note,
            false,
            $request->boolean('auto_print')
        );
        $copyType = (string) $request->query('copy_type', $request->query('copy', 'original'));
        $copies = (int) $request->query('copies', ($copyType === 'all' ? 3 : 1));
        $data['copyType'] = $copyType;
        $data['copies'] = $copies;
        $data['copiesList'] = \App\Http\Controllers\Sales\InvoiceController::resolveCopies($copyType, $copies);

        return view('payments.credit-notes.preview', $data);
    }

    public function pdf(Request $request, CreditNote $credit_note): Response
    {
        $data = $this->buildPrintViewData($credit_note, true, false);
        $copyType = (string) $request->query('copy_type', $request->query('copy', 'original'));
        $copies = (int) $request->query('copies', ($copyType === 'all' ? 3 : 1));
        $data['copyType'] = $copyType;
        $data['copies'] = $copies;
        $data['copiesList'] = \App\Http\Controllers\Sales\InvoiceController::resolveCopies($copyType, $copies);
        $pdf = Pdf::loadView('payments.credit-notes.preview', $data)
            ->setPaper('a4', 'portrait');

        $filename = 'CreditNote-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', $credit_note->credit_note_no) . '.pdf';

        return $pdf->download($filename);
    }

    public function edit(CreditNote $credit_note): View|RedirectResponse
    {
        if (! in_array($credit_note->status, ['draft', 'pending'], true)) {
            return redirect()
                ->route('credit-notes.show', $credit_note)
                ->with('error', 'Only draft credit notes can be edited.');
        }

        $credit_note->load(['items.product', 'items.uom', 'customer', 'invoice']);
        $request = request();

        $products = Product::query()
            ->with(['baseUom', 'alternateUom', 'productUoms.uom'])
            ->where('is_active', true)
            ->where('is_hidden', false)
            ->orderBy('name')
            ->get();

        $productUomsMap = $products->mapWithKeys(
            fn (Product $p) => [(string) $p->id => $this->formatProductUomPayload($p)]
        )->all();

        $company = Company::find($request->user()?->company_id) ?? Company::resolveCurrent() ?? Company::first();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $customerTaxMeta = $customers->mapWithKeys(fn (Customer $c) => [
            (string) $c->id => [
                'tax_type' => $this->resolveTaxTypeForCustomer($c, $company),
                'state' => trim((string) ($c->shipping_state ?: ($c->state ?: ''))),
                'gstin' => trim((string) ($c->gstin ?: '')),
            ],
        ])->all();

        $invoices = $credit_note->customer_id
            ? $this->eligibleInvoicesForCustomer((int) $credit_note->customer_id, $request->user()?->company_id)
                ->map(fn (Invoice $inv) => $this->formatInvoiceOption($inv))
                ->values()
                ->all()
            : [];

        $initialLines = $credit_note->items->map(fn ($line) => [
            'product_id' => (string) ($line->product_id ?? ''),
            'hsn_code' => (string) ($line->hsn_code ?? ''),
            'uom_id' => (string) ($line->uom_id ?? ''),
            'quantity' => (float) $line->quantity,
            'unit_price' => (float) $line->unit_price,
            'tax_rate' => (float) $line->tax_rate,
            'tax_amount' => (float) $line->tax_amount,
            'description' => (string) ($line->description ?? ''),
        ])->values()->all();

        return view('payments.credit-notes.form', [
            'item' => $credit_note,
            'customers' => $customers,
            'customerTaxMeta' => $customerTaxMeta,
            'defaultTaxType' => old('tax_type', $credit_note->tax_type ?: 'intra'),
            'invoices' => $invoices,
            'initialLines' => $initialLines,
            'products' => $products,
            'productUomsMap' => $productUomsMap,
            'uoms' => Uom::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, CreditNote $credit_note): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'invoice_id' => 'nullable|exists:invoices,id',
            'credit_note_date' => 'required|date',
            'reason' => 'required|in:return,price,scheme,damage,settlement,interest_reversal,other',
            'tax_type' => 'nullable|in:intra,inter',
            'affects_stock' => 'nullable|boolean',
            'notes' => 'nullable|string',
            'terms_and_conditions' => 'nullable|string',
            'round_off' => 'nullable|numeric',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.uom_id' => 'nullable|exists:uoms,id',
            'items.*.hsn_code' => 'nullable|string|max:20',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.tax_amount' => 'nullable|numeric|min:0',
            'items.*.description' => 'nullable|string',
        ]);

        $validated['affects_stock'] = $request->boolean('affects_stock');
        $this->financialYearService->assertOpen($validated['credit_note_date']);

        try {
            $creditNote = $this->creditNoteService->update($credit_note, $validated, $request->user());
        } catch (InvalidArgumentException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Credit note updated.', 'credit-notes.show', ['credit_note' => $creditNote]);
    }

    public function destroy(CreditNote $credit_note): RedirectResponse
    {
        try {
            $this->creditNoteService->deleteDraft($credit_note, request()->user());
        } catch (InvalidArgumentException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Credit note deleted.', 'credit-notes.index');
    }

    public function approve(CreditNote $credit_note): RedirectResponse
    {
        try {
            $this->creditNoteService->approve($credit_note, request()->user());
        } catch (InvalidArgumentException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Credit note approved.');
    }

    public function post(CreditNote $credit_note): RedirectResponse
    {
        try {
            $this->creditNoteService->post($credit_note, request()->user());
        } catch (InvalidArgumentException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Credit note posted to receivables.');
    }

    protected function eligibleInvoicesForCustomer(int $customerId, ?int $companyId = null, string $search = '')
    {
        return Invoice::query()
            ->with('customer:id,name')
            ->where('customer_id', $customerId)
            ->whereNotIn('status', ['cancelled', 'canceled'])
            ->when($companyId, fn ($q) => $q->where(fn ($sub) => $sub
                ->where('company_id', $companyId)
                ->orWhereNull('company_id')))
            ->when($search !== '', function ($q) use ($search) {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $search);
                $like = '%' . $escaped . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('invoice_no', 'like', $like)
                        ->orWhere('reference_no', 'like', $like)
                        ->orWhere('order_no', 'like', $like);
                });
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatInvoiceOption(Invoice $invoice): array
    {
        $total = (float) ($invoice->grand_total ?? 0);
        $paid = (float) ($invoice->paid_amount ?? 0);
        $outstanding = max(0.0, round($total - $paid, 2));
        $dateStr = $invoice->invoice_date?->format('d M Y') ?? '';

        $parts = [$invoice->invoice_no];
        if ($invoice->customer?->name) {
            $parts[] = $invoice->customer->name;
        }
        if ($dateStr !== '') {
            $parts[] = $dateStr;
        }
        $parts[] = 'Total: ₹' . number_format($total, 2);
        $parts[] = 'Bal: ₹' . number_format($outstanding, 2);

        return [
            'id' => (string) $invoice->id,
            'invoice_no' => $invoice->invoice_no,
            'customer_id' => (string) $invoice->customer_id,
            'customer_name' => $invoice->customer?->name ?? '',
            'invoice_date' => $invoice->invoice_date?->format('Y-m-d'),
            'grand_total' => $total,
            'outstanding_amount' => $outstanding,
            'status' => $invoice->status,
            'label' => implode(' · ', $parts),
        ];
    }

    /**
     * Build ordered invoice line payloads including previously credited and remaining quantities.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildInvoiceItemLines(Invoice $invoice): array
    {
        $creditedByProduct = [];
        $previousNotes = CreditNote::query()
            ->with('items')
            ->where('invoice_id', $invoice->id)
            ->where('status', '!=', 'cancelled')
            ->get();

        foreach ($previousNotes as $cn) {
            foreach ($cn->items as $cnItem) {
                $key = $cnItem->product_id ? ('p_' . $cnItem->product_id) : ('d_' . mb_strtolower(trim((string) $cnItem->description)));
                $creditedByProduct[$key] = ($creditedByProduct[$key] ?? 0.0) + (float) $cnItem->quantity;
            }
        }

        $lines = [];
        foreach ($invoice->items->sortBy('id') as $invItem) {
            $key = $invItem->product_id ? ('p_' . $invItem->product_id) : ('d_' . mb_strtolower(trim((string) ($invItem->description ?: $invItem->item_name))));
            $originalQty = (float) $invItem->quantity;
            $availableCredited = (float) ($creditedByProduct[$key] ?? 0.0);
            $creditedForThisLine = min($originalQty, $availableCredited);
            $creditedByProduct[$key] = max(0.0, $availableCredited - $creditedForThisLine);

            $remainingQty = max(0.0, round($originalQty - $creditedForThisLine, 4));
            $taxRate = (float) ($invItem->tax_rate ?? ($invItem->product?->tax_rate ?? 0));
            $discountAmount = (float) ($invItem->discount_amount ?? 0);
            $taxableAmount = (float) ($invItem->taxable_amount ?? 0);
            $netUnitPrice = $originalQty > 0 && $taxableAmount > 0
                ? round($taxableAmount / $originalQty, 2)
                : (float) ($invItem->unit_price ?? 0);

            $defaultTaxAmount = round(($remainingQty * $netUnitPrice) * ($taxRate / 100), 2);
            $defaultLineTotal = round(($remainingQty * $netUnitPrice) + $defaultTaxAmount, 2);

            $allowedUoms = $invItem->product
                ? $invItem->product->getAllowedUoms()->values()->all()
                : [];
            if ($invItem->uom_id && $invItem->uom && ! collect($allowedUoms)->contains('id', (string) $invItem->uom_id)) {
                $allowedUoms[] = [
                    'id' => (string) $invItem->uom_id,
                    'code' => $invItem->uom->code,
                    'name' => $invItem->uom->name,
                    'is_base' => false,
                    'label' => 'Invoice UOM',
                ];
            }

            $lines[] = [
                'invoice_item_id' => $invItem->id,
                'product_id' => $invItem->product_id ? (string) $invItem->product_id : '',
                'product_name' => $invItem->product?->name ?? ($invItem->description ?: 'Item'),
                'hsn_code' => $invItem->hsn_code ?: ($invItem->product?->hsn_code ?? ''),
                'uom_id' => $invItem->uom_id ? (string) $invItem->uom_id : '',
                'uom_code' => $invItem->uom?->code ?? ($invItem->uom?->name ?? ''),
                'allowed_uoms' => $allowedUoms,
                'original_qty' => $originalQty,
                'credited_qty' => round($creditedForThisLine, 4),
                'remaining_qty' => $remainingQty,
                'quantity' => $remainingQty,
                'unit_price' => $netUnitPrice,
                'gross_unit_price' => (float) ($invItem->unit_price ?? 0),
                'discount_amount' => $discountAmount,
                'taxable_amount' => round($remainingQty * $netUnitPrice, 2),
                'tax_rate' => $taxRate,
                'tax_amount' => $defaultTaxAmount,
                'line_total' => $defaultLineTotal,
                'description' => $invItem->description ?: ($invItem->product?->name ?? ''),
            ];
        }

        return $lines;
    }

    /**
     * Format a product's base, alternate, and additional UOM options for the Credit Note UI.
     *
     * @return array<string, mixed>
     */
    protected function formatProductUomPayload(Product $product): array
    {
        $allowedUoms = $product->getAllowedUoms()->values()->all();
        $baseUomId = $product->base_uom_id
            ? (string) $product->base_uom_id
            : ($allowedUoms[0]['id'] ?? '');

        return [
            'product_id' => (string) $product->id,
            'hsn_code' => $product->hsn_code ?? '',
            'base_uom_id' => $baseUomId,
            'alternate_uom_id' => $product->alternate_uom_id ? (string) $product->alternate_uom_id : '',
            'conversion_factor' => (float) ($product->conversion_factor ?? 1),
            'allowed_uoms' => $allowedUoms,
            'selling_price' => (float) ($product->selling_price ?? 0),
            'alt_selling_price' => (float) ($product->alt_selling_price ?? 0),
            'tax_rate' => (float) ($product->tax_rate ?? 0),
        ];
    }

    protected function resolveTaxTypeForCustomer(Customer $customer, ?Company $company): string
    {
        $sellerState = GstTaxCalculationService::resolveSellerState($company);
        $customerState = trim((string) ($customer->shipping_state ?: ($customer->state ?: '')));
        if ($sellerState !== '' && $customerState !== '') {
            return GstTaxCalculationService::isIntraState($sellerState, $customerState) ? 'intra' : 'inter';
        }

        $sellerGstin = trim((string) ($company?->gstin ?? ''));
        $buyerGstin = trim((string) ($customer->gstin ?? ''));
        if (strlen($sellerGstin) >= 2 && strlen($buyerGstin) >= 2 && ctype_digit(substr($sellerGstin, 0, 2)) && ctype_digit(substr($buyerGstin, 0, 2))) {
            return substr($sellerGstin, 0, 2) === substr($buyerGstin, 0, 2) ? 'intra' : 'inter';
        }

        return 'intra';
    }

    protected function resolveTaxTypeForInvoice(Invoice $invoice, ?Company $company): string
    {
        if (in_array($invoice->tax_type, ['intra', 'inter'], true)) {
            return $invoice->tax_type;
        }
        if ((float) ($invoice->igst_amount ?? 0) > 0) {
            return 'inter';
        }
        if ($invoice->customer) {
            return $this->resolveTaxTypeForCustomer($invoice->customer, $company);
        }

        return 'intra';
    }

    /**
     * Prepare all view data for Credit Note Print Preview and PDF download.
     *
     * @return array<string, mixed>
     */
    protected function buildPrintViewData(CreditNote $creditNote, bool $isPdf, bool $autoPrint = false): array
    {
        $creditNote->load([
            'customer',
            'invoice.billingAddress',
            'invoice.shippingAddress',
            'invoice.items',
            'items.product.baseUom',
            'items.uom',
        ]);

        $invoice = $creditNote->invoice;
        $customer = $creditNote->customer;
        $company = Company::find($invoice?->company_id ?? $customer?->company_id)
            ?? Company::resolveCurrent()
            ?? Company::query()->first();

        $logoSrc = null;
        if ($company) {
            $cleanLogo = $company->getCleanLogoPath();
            if ($cleanLogo && $isPdf && Storage::disk('public')->exists($cleanLogo)) {
                $mime = Storage::disk('public')->mimeType($cleanLogo) ?: 'image/png';
                $logoSrc = 'data:' . $mime . ';base64,' . base64_encode(Storage::disk('public')->get($cleanLogo));
            } else {
                $logoSrc = $company->logo_url;
            }
        }

        $gstCompliance = app(GstComplianceService::class);
        $companyStateCode = $gstCompliance->resolveStateCode($company?->state, $company?->gstin);

        $taxType = in_array($creditNote->tax_type, ['intra', 'inter'], true)
            ? $creditNote->tax_type
            : (((float) $creditNote->igst_amount > 0 || ($invoice && $invoice->tax_type === 'inter')) ? 'inter' : 'intra');
        $isIntra = $taxType === 'intra';

        $invoiceItemsByProduct = $invoice
            ? $invoice->items->groupBy('product_id')
            : collect();

        $lines = [];
        $gstGroups = [];
        $totalQty = 0.0;
        $unitSet = [];

        foreach ($creditNote->items as $idx => $line) {
            $invItem = $line->product_id
                ? $invoiceItemsByProduct->get($line->product_id)?->first()
                : null;

            $qty = (float) $line->quantity;
            $rate = (float) $line->unit_price;
            $taxable = (float) $line->taxable_amount > 0
                ? (float) $line->taxable_amount
                : round($qty * $rate, 2);

            $taxRate = (float) $line->tax_rate;
            if ($taxRate <= 0 && $taxable > 0 && (float) $line->tax_amount > 0) {
                $taxRate = round(((float) $line->tax_amount / $taxable) * 100, 2);
            }

            $lineTax = (float) $line->tax_amount;
            $cgstAmt = (float) $line->cgst_amount;
            $sgstAmt = (float) $line->sgst_amount;
            $igstAmt = (float) $line->igst_amount;
            if ($lineTax > 0 && $cgstAmt == 0.0 && $sgstAmt == 0.0 && $igstAmt == 0.0) {
                if ($isIntra) {
                    $cgstAmt = round($lineTax / 2, 2);
                    $sgstAmt = round($lineTax - $cgstAmt, 2);
                } else {
                    $igstAmt = $lineTax;
                }
            }

            $cgstRate = (float) $line->cgst_rate > 0 ? (float) $line->cgst_rate : ($isIntra ? round($taxRate / 2, 2) : 0.0);
            $sgstRate = (float) $line->sgst_rate > 0 ? (float) $line->sgst_rate : ($isIntra ? round($taxRate / 2, 2) : 0.0);
            $igstRate = (float) $line->igst_rate > 0 ? (float) $line->igst_rate : ($isIntra ? 0.0 : $taxRate);

            $unit = $line->uom?->code ?: ($line->product?->baseUom?->code ?: 'Pcs');
            $unitSet[$unit] = true;
            $totalQty += $qty;

            $discPct = 0.0;
            if ($invItem) {
                if (($invItem->discount_type ?? '') === 'percent' && (float) ($invItem->discount_value ?? 0) > 0) {
                    $discPct = (float) $invItem->discount_value;
                } elseif ((float) ($invItem->discount_amount ?? 0) > 0 && (float) ($invItem->unit_price ?? 0) > 0 && (float) ($invItem->quantity ?? 0) > 0) {
                    $gross = (float) $invItem->unit_price * (float) $invItem->quantity;
                    $discPct = $gross > 0 ? round(((float) $invItem->discount_amount / $gross) * 100, 2) : 0.0;
                }
            }

            $lines[] = [
                'sr_no' => $idx + 1,
                'description' => $line->product?->name ?: ($line->description ?: 'Item'),
                'sub_description' => ($line->product && $line->description && $line->description !== $line->product->name) ? $line->description : '',
                'hsn_code' => $line->hsn_code ?: ($line->product?->hsn_code ?: ($invItem?->hsn_code ?: '')),
                'part_no' => $line->product?->sku ?: ($line->product?->serial_no ?: ''),
                'quantity' => $qty,
                'unit' => $unit,
                'rate' => $rate,
                'discount_percent' => $discPct,
                'taxable_amount' => $taxable,
                'tax_rate' => $taxRate,
                'cgst_rate' => $cgstRate,
                'sgst_rate' => $sgstRate,
                'igst_rate' => $igstRate,
                'tax_amount' => $lineTax,
                'cgst_amount' => $cgstAmt,
                'sgst_amount' => $sgstAmt,
                'igst_amount' => $igstAmt,
                'line_total' => (float) $line->line_total,
            ];

            $rateKey = number_format($taxRate, 2, '.', '');
            if (! isset($gstGroups[$rateKey])) {
                $gstGroups[$rateKey] = [
                    'tax_rate' => $taxRate,
                    'cgst_rate' => $cgstRate,
                    'sgst_rate' => $sgstRate,
                    'igst_rate' => $igstRate,
                    'taxable_value' => 0.0,
                    'cgst_amount' => 0.0,
                    'sgst_amount' => 0.0,
                    'igst_amount' => 0.0,
                    'total_tax' => 0.0,
                ];
            }
            $gstGroups[$rateKey]['taxable_value'] = round($gstGroups[$rateKey]['taxable_value'] + $taxable, 2);
            $gstGroups[$rateKey]['cgst_amount'] = round($gstGroups[$rateKey]['cgst_amount'] + $cgstAmt, 2);
            $gstGroups[$rateKey]['sgst_amount'] = round($gstGroups[$rateKey]['sgst_amount'] + $sgstAmt, 2);
            $gstGroups[$rateKey]['igst_amount'] = round($gstGroups[$rateKey]['igst_amount'] + $igstAmt, 2);
            $gstGroups[$rateKey]['total_tax'] = round($gstGroups[$rateKey]['total_tax'] + $lineTax, 2);
        }

        ksort($gstGroups);

        $subtotal = (float) $creditNote->subtotal;
        $taxAmount = (float) $creditNote->tax_amount;
        $cgstTotal = (float) $creditNote->cgst_amount;
        $sgstTotal = (float) $creditNote->sgst_amount;
        $igstTotal = (float) $creditNote->igst_amount;
        if ($taxAmount > 0 && $cgstTotal == 0.0 && $sgstTotal == 0.0 && $igstTotal == 0.0) {
            if ($isIntra) {
                $cgstTotal = round($taxAmount / 2, 2);
                $sgstTotal = round($taxAmount - $cgstTotal, 2);
            } else {
                $igstTotal = $taxAmount;
            }
        }

        $grandTotal = (float) $creditNote->grand_total;
        $roundOff = (float) ($creditNote->round_off ?? 0);
        if (abs($roundOff) < 0.005) {
            $roundOff = round($grandTotal - ($subtotal + $taxAmount), 2);
            if (abs($roundOff) < 0.005) {
                $roundOff = 0.0;
            }
        }

        $formatInrWords = static function (float $val): string {
            $words = DocumentExporter::numberToIndianWords($val);
            return 'INR ' . preg_replace('/^Rupees\s+/i', '', $words);
        };

        $billAddr = $invoice?->billingAddress;
        $shipAddr = $invoice?->shippingAddress;

        $buyerGstin = trim((string) ($billAddr?->gstin ?: ($customer?->gstin ?: '')));
        $buyerPan = trim((string) ($customer?->pan ?: (strlen($buyerGstin) >= 12 ? substr($buyerGstin, 2, 10) : '')));
        $buyerState = trim((string) ($billAddr?->state ?: ($customer?->state ?: '')));
        $buyerStateCode = $gstCompliance->resolveStateCode($buyerState, $buyerGstin);

        $shipGstin = trim((string) ($shipAddr?->gstin ?: $buyerGstin));
        $shipPan = trim((string) ($customer?->pan ?: (strlen($shipGstin) >= 12 ? substr($shipGstin, 2, 10) : '')));
        $shipState = trim((string) ($shipAddr?->state ?: ($customer?->shipping_state ?: $buyerState)));
        $shipStateCode = $gstCompliance->resolveStateCode($shipState, $shipGstin);

        $buyer = [
            'name' => $customer?->name ?? '—',
            'address' => trim((string) ($invoice?->billing_address ?: ($billAddr?->address ?: ($customer?->address ?: '')))),
            'city' => trim((string) ($billAddr?->city ?: ($customer?->city ?: ''))),
            'pincode' => trim((string) ($billAddr?->pincode ?: ($customer?->pincode ?: ''))),
            'gstin' => $buyerGstin,
            'pan' => $buyerPan,
            'state' => $buyerState,
            'state_code' => $buyerStateCode,
            'contact_person' => trim((string) ($customer?->contact_person ?: '')),
            'phone' => trim((string) ($billAddr?->phone ?: ($customer?->phone ?: ''))),
            'email' => trim((string) ($customer?->email ?: '')),
        ];

        $consignee = [
            'name' => $customer?->name ?? '—',
            'address' => trim((string) ($invoice?->shipping_address ?: ($shipAddr?->address ?: ($customer?->shipping_address ?: $buyer['address'])))),
            'city' => trim((string) ($shipAddr?->city ?: ($customer?->shipping_city ?: $buyer['city']))),
            'pincode' => trim((string) ($shipAddr?->pincode ?: ($customer?->shipping_pincode ?: $buyer['pincode']))),
            'gstin' => $shipGstin,
            'pan' => $shipPan,
            'state' => $shipState,
            'state_code' => $shipStateCode,
            'contact_person' => trim((string) ($shipAddr?->contact_person ?? ($customer?->contact_person ?: ''))),
            'phone' => trim((string) ($shipAddr?->phone ?: ($customer?->shipping_phone ?: $buyer['phone']))),
            'email' => trim((string) ($customer?->email ?: '')),
        ];

        return [
            'creditNote' => $creditNote,
            'invoice' => $invoice,
            'company' => $company,
            'companyStateCode' => $companyStateCode,
            'logoSrc' => $logoSrc,
            'buyer' => $buyer,
            'consignee' => $consignee,
            'taxType' => $taxType,
            'isIntra' => $isIntra,
            'lines' => $lines,
            'totalQty' => $totalQty,
            'totalQtyUnit' => count($unitSet) === 1 ? array_key_first($unitSet) : 'Units',
            'subtotal' => $subtotal,
            'cgstTotal' => $cgstTotal,
            'sgstTotal' => $sgstTotal,
            'igstTotal' => $igstTotal,
            'taxAmount' => $taxAmount,
            'roundOff' => $roundOff,
            'grandTotal' => $grandTotal,
            'gstGroups' => array_values($gstGroups),
            'amountInWords' => $formatInrWords($grandTotal),
            'taxAmountInWords' => $formatInrWords($taxAmount),
            'isPdf' => $isPdf,
            'autoPrint' => $autoPrint,
        ];
    }
}
