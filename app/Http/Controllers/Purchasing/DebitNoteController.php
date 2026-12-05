<?php

namespace App\Http\Controllers\Purchasing;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Master\Services\GstTaxCalculationService;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Organization\Services\FinancialYearService;
use App\Domains\Purchasing\Models\DebitNote;
use App\Domains\Purchasing\Models\PurchaseInvoice;
use App\Domains\Purchasing\Services\DebitNoteService;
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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class DebitNoteController extends Controller
{
    use SortableAndSearchable;

    public function __construct(
        protected DebitNoteService $debitNoteService,
        protected FinancialYearService $financialYearService,
    ) {}

    public function index(Request $request): View
    {
        $query = DebitNote::query()
            ->with(['supplier', 'purchaseInvoice'])
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->supplier_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('reason'), fn ($q) => $q->where('reason', $request->reason))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('debit_note_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('debit_note_date', '<=', $request->date_to));

        $this->applySearch(
            $query,
            $request->input('search'),
            ['debit_note_no', 'reason', 'status', 'notes'],
            ['supplier' => ['name'], 'purchaseInvoice' => ['invoice_no']]
        );

        $allowedSorts = [
            'debit_note_no' => 'debit_note_no',
            'reason' => 'reason',
            'status' => 'status',
            'grand_total' => 'grand_total',
            'debit_note_date' => 'debit_note_date',
            'supplier' => function ($q, $dir) {
                $q->join('customers', 'debit_notes.supplier_id', '=', 'customers.id')
                    ->orderBy('customers.name', $dir)
                    ->select('debit_notes.*');
            },
        ];

        $sortData = $this->applySorting(
            $query,
            $request,
            $allowedSorts,
            defaultSort: 'debit_note_date',
            defaultDirection: 'desc'
        );

        return view('purchasing.debit-notes.index', [
            'items' => $query->paginate(15)->withQueryString(),
            'suppliers' => Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'filters' => $request->only(['search', 'supplier_id', 'status', 'reason', 'date_from', 'date_to']),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function create(Request $request): View
    {
        $selectedSupplierId = $request->input('supplier_id', old('supplier_id'));
        // Include all active parties so names from Party Master always appear when selected.
        $suppliers = Customer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'party_type', 'is_active']);

        // Always include the selected party so the searchable select can show its name.
        if ($selectedSupplierId && ! $suppliers->contains('id', (int) $selectedSupplierId)) {
            $selectedSupplier = Customer::query()->find($selectedSupplierId);
            if ($selectedSupplier) {
                $suppliers = $suppliers->prepend($selectedSupplier)->unique('id')->sortBy('name')->values();
            }
        }

        $invoiceOptions = PurchaseInvoice::query()
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->get(['id', 'invoice_no', 'supplier_id', 'invoice_date'])
            ->map(fn (PurchaseInvoice $invoice) => [
                'id' => (string) $invoice->id,
                'supplier_id' => (string) $invoice->supplier_id,
                'label' => trim(($invoice->invoice_no ?: ('PI#'.$invoice->id))
                    .' · '
                    .optional($invoice->invoice_date)->format('d M Y')),
            ])
            ->values();

        $company = Company::find($request->user()?->company_id) ?? Company::resolveCurrent() ?? Company::query()->first();
        $supplierTaxMeta = $suppliers->mapWithKeys(function (Customer $supplier) use ($company) {
            $sellerState = GstTaxCalculationService::resolveSellerState($company);
            $supplierState = trim((string) ($supplier->shipping_state ?: ($supplier->state ?: '')));
            $taxType = 'intra';
            if ($sellerState !== '' && $supplierState !== '') {
                $taxType = GstTaxCalculationService::isIntraState($sellerState, $supplierState) ? 'intra' : 'inter';
            }

            return [(string) $supplier->id => [
                'tax_type' => $taxType,
                'state' => $supplierState,
            ]];
        })->all();

        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $defaultWarehouseId = old('warehouse_id')
            ?: ($warehouses->firstWhere('is_default', true)?->id
                ?? $warehouses->first()?->id);

        return view('purchasing.debit-notes.form', [
            'item' => new DebitNote([
                'debit_note_date' => now()->toDateString(),
                'supplier_id' => $selectedSupplierId,
                'purchase_invoice_id' => $request->input('purchase_invoice_id'),
                'reason' => 'return',
                'warehouse_id' => $defaultWarehouseId,
            ]),
            'suppliers' => $suppliers,
            'supplierTaxMeta' => $supplierTaxMeta,
            'defaultTaxType' => old('tax_type', $selectedSupplierId && isset($supplierTaxMeta[(string) $selectedSupplierId])
                ? $supplierTaxMeta[(string) $selectedSupplierId]['tax_type']
                : 'intra'),
            'invoiceOptions' => $invoiceOptions,
            'products' => Product::where('is_active', true)->where('is_hidden', false)->orderBy('name')->get(),
            'uoms' => Uom::where('is_active', true)->orderBy('name')->get(),
            'warehouses' => $warehouses,
            'defaultWarehouseId' => $defaultWarehouseId,
        ]);
    }

    public function supplierPurchaseInvoices(Request $request, Customer $supplier): JsonResponse
    {
        $search = trim((string) $request->input('q', ''));
        $companyId = $request->user()?->company_id;

        $invoices = $this->eligibleInvoicesForSupplier($supplier->id, $companyId, $search)
            ->map(fn (PurchaseInvoice $inv) => $this->formatInvoiceOption($inv))
            ->values();

        return response()->json([
            'invoices' => $invoices,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:customers,id',
            'purchase_invoice_id' => [
                'nullable',
                'integer',
                Rule::exists('purchase_invoices', 'id')->where(
                    fn ($q) => $q->where('supplier_id', $request->integer('supplier_id'))
                ),
            ],
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'debit_note_date' => 'required|date',
            'reason' => 'required|in:return,price,damage,shortage,other',
            'tax_type' => 'nullable|in:intra,inter',
            'affects_stock' => 'nullable|boolean',
            'notes' => 'nullable|string',
            'terms_and_conditions' => 'nullable|string',
            'round_off' => 'nullable|numeric',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.uom_id' => 'nullable|exists:uoms,id',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.tax_amount' => 'nullable|numeric|min:0',
            'items.*.description' => 'nullable|string',
        ], [
            'purchase_invoice_id.exists' => 'Selected purchase invoice does not belong to the selected party.',
        ]);

        if (! empty($validated['purchase_invoice_id'])) {
            $linkedInvoice = PurchaseInvoice::query()->findOrFail($validated['purchase_invoice_id']);
            if ((int) $linkedInvoice->supplier_id !== (int) $validated['supplier_id']) {
                throw ValidationException::withMessages([
                    'purchase_invoice_id' => 'Selected Purchase Invoice does not belong to the chosen Supplier.',
                ]);
            }
            if ($linkedInvoice->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'purchase_invoice_id' => 'Cancelled Purchase Invoices cannot be linked to a Debit Note.',
                ]);
            }
        }

        $this->financialYearService->assertOpen($validated['debit_note_date']);
        $validated['affects_stock'] = $request->boolean('affects_stock');
        $validated['company_id'] = Customer::query()->whereKey($validated['supplier_id'])->value('company_id');

        $note = $this->debitNoteService->create($validated, $request->user());

        return $this->flashSuccess('Debit note created.', 'purchasing.debit-notes.show', ['debitNote' => $note]);
    }

    public function show(DebitNote $debitNote): View
    {
        $debitNote->load(['supplier', 'purchaseInvoice', 'items.product', 'items.uom', 'approver', 'warehouse']);

        return view('purchasing.debit-notes.show', ['item' => $debitNote]);
    }

    public function edit(Request $request, DebitNote $debitNote): View|RedirectResponse
    {
        if ($debitNote->status !== 'draft') {
            return redirect()
                ->route('purchasing.debit-notes.show', $debitNote)
                ->with('error', 'Only draft debit notes can be edited.');
        }

        $debitNote->load(['items.product', 'items.uom', 'supplier', 'purchaseInvoice', 'warehouse']);

        $suppliers = Customer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'party_type', 'is_active', 'state', 'shipping_state', 'gstin']);

        if ($debitNote->supplier_id && ! $suppliers->contains('id', (int) $debitNote->supplier_id) && $debitNote->supplier) {
            $suppliers = $suppliers->prepend($debitNote->supplier)->unique('id')->sortBy('name')->values();
        }

        $invoiceOptions = PurchaseInvoice::query()
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->get(['id', 'invoice_no', 'supplier_id', 'invoice_date'])
            ->map(fn (PurchaseInvoice $invoice) => [
                'id' => (string) $invoice->id,
                'supplier_id' => (string) $invoice->supplier_id,
                'label' => trim(($invoice->invoice_no ?: ('PI#'.$invoice->id))
                    .' · '
                    .optional($invoice->invoice_date)->format('d M Y')),
            ])
            ->values();

        $company = Company::find($request->user()?->company_id) ?? Company::resolveCurrent() ?? Company::query()->first();
        $supplierTaxMeta = $suppliers->mapWithKeys(function (Customer $supplier) use ($company) {
            $sellerState = GstTaxCalculationService::resolveSellerState($company);
            $supplierState = trim((string) ($supplier->shipping_state ?: ($supplier->state ?: '')));
            $taxType = 'intra';
            if ($sellerState !== '' && $supplierState !== '') {
                $taxType = GstTaxCalculationService::isIntraState($sellerState, $supplierState) ? 'intra' : 'inter';
            }

            return [(string) $supplier->id => [
                'tax_type' => $taxType,
                'state' => $supplierState,
            ]];
        })->all();

        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        return view('purchasing.debit-notes.form', [
            'item' => $debitNote,
            'suppliers' => $suppliers,
            'supplierTaxMeta' => $supplierTaxMeta,
            'defaultTaxType' => old('tax_type', $debitNote->tax_type ?: 'intra'),
            'invoiceOptions' => $invoiceOptions,
            'products' => Product::where('is_active', true)->where('is_hidden', false)->orderBy('name')->get(),
            'uoms' => Uom::where('is_active', true)->orderBy('name')->get(),
            'warehouses' => $warehouses,
            'defaultWarehouseId' => old('warehouse_id', $debitNote->warehouse_id),
            'initialLines' => $debitNote->items->map(fn ($line) => [
                'product_id' => (string) ($line->product_id ?? ''),
                'uom_id' => (string) ($line->uom_id ?? ''),
                'quantity' => (float) $line->quantity,
                'unit_cost' => (float) $line->unit_cost,
                'tax_percent' => (float) $line->quantity > 0 && (float) $line->unit_cost > 0
                    ? round(((float) $line->tax_amount / max(0.0001, (float) $line->quantity * (float) $line->unit_cost)) * 100, 2)
                    : 0,
                'description' => (string) ($line->description ?? ''),
            ])->values()->all(),
        ]);
    }

    public function update(Request $request, DebitNote $debitNote): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:customers,id',
            'purchase_invoice_id' => [
                'nullable',
                'integer',
                Rule::exists('purchase_invoices', 'id')->where(
                    fn ($q) => $q->where('supplier_id', $request->integer('supplier_id'))
                ),
            ],
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'debit_note_date' => 'required|date',
            'reason' => 'required|in:return,price,damage,shortage,other',
            'tax_type' => 'nullable|in:intra,inter',
            'affects_stock' => 'nullable|boolean',
            'notes' => 'nullable|string',
            'terms_and_conditions' => 'nullable|string',
            'round_off' => 'nullable|numeric',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.uom_id' => 'nullable|exists:uoms,id',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.tax_amount' => 'nullable|numeric|min:0',
            'items.*.description' => 'nullable|string',
        ], [
            'purchase_invoice_id.exists' => 'Selected purchase invoice does not belong to the selected party.',
        ]);

        $this->financialYearService->assertOpen($validated['debit_note_date']);
        $validated['affects_stock'] = $request->boolean('affects_stock');
        $validated['company_id'] = Customer::query()->whereKey($validated['supplier_id'])->value('company_id');

        try {
            $note = $this->debitNoteService->update($debitNote, $validated, $request->user());
        } catch (InvalidArgumentException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Debit note updated.', 'purchasing.debit-notes.show', ['debitNote' => $note]);
    }

    public function destroy(DebitNote $debitNote): RedirectResponse
    {
        try {
            $this->debitNoteService->deleteDraft($debitNote, request()->user());
        } catch (InvalidArgumentException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Debit note deleted.', 'purchasing.debit-notes.index');
    }

    public function preview(Request $request, DebitNote $debitNote): View
    {
        $data = $this->buildPrintViewData(
            $debitNote,
            false,
            $request->boolean('auto_print')
        );
        $copyType = (string) $request->query('copy_type', $request->query('copy', 'original'));
        $copies = (int) $request->query('copies', ($copyType === 'all' ? 3 : 1));
        $data['copyType'] = $copyType;
        $data['copies'] = $copies;
        $data['copiesList'] = \App\Http\Controllers\Sales\InvoiceController::resolveCopies($copyType, $copies);

        return view('purchasing.debit-notes.preview', $data);
    }

    public function pdf(Request $request, DebitNote $debitNote): Response
    {
        $data = $this->buildPrintViewData($debitNote, true, false);
        $copyType = (string) $request->query('copy_type', $request->query('copy', 'original'));
        $copies = (int) $request->query('copies', ($copyType === 'all' ? 3 : 1));
        $data['copyType'] = $copyType;
        $data['copies'] = $copies;
        $data['copiesList'] = \App\Http\Controllers\Sales\InvoiceController::resolveCopies($copyType, $copies);
        $pdf = Pdf::loadView('purchasing.debit-notes.preview', $data)
            ->setPaper('a4', 'portrait');

        $filename = 'DebitNote-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', $debitNote->debit_note_no) . '.pdf';

        return $pdf->download($filename);
    }

    public function approve(DebitNote $debitNote): RedirectResponse
    {
        try {
            $this->debitNoteService->approve($debitNote, request()->user());
        } catch (InvalidArgumentException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Debit note approved.');
    }

    public function post(DebitNote $debitNote): RedirectResponse
    {
        try {
            $this->debitNoteService->post($debitNote, request()->user());
        } catch (InvalidArgumentException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Debit note posted to payables.');
    }

    public function cancel(DebitNote $debitNote): RedirectResponse
    {
        try {
            $this->debitNoteService->cancel($debitNote, request()->user());
        } catch (InvalidArgumentException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Debit note cancelled.');
    }

    /**
     * Prepare all view data for Debit Note Print Preview and PDF download.
     *
     * @return array<string, mixed>
     */
    protected function buildPrintViewData(DebitNote $debitNote, bool $isPdf, bool $autoPrint = false): array
    {
        $debitNote->load([
            'supplier',
            'purchaseInvoice.billingAddress',
            'purchaseInvoice.shippingAddress',
            'purchaseInvoice.items',
            'items.product.baseUom',
            'items.uom',
        ]);

        $invoice = $debitNote->purchaseInvoice;
        $supplier = $debitNote->supplier;
        $company = Company::find($debitNote->company_id ?? $invoice?->company_id ?? $supplier?->company_id)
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

        $taxType = $this->resolveTaxTypeForDebitNote($debitNote, $invoice, $supplier, $company);
        $isIntra = $taxType === 'intra';

        $invoiceItemsByProduct = $invoice
            ? $invoice->items->groupBy('product_id')
            : collect();

        $lines = [];
        $gstGroups = [];
        $totalQty = 0.0;
        $unitSet = [];
        $computedCgst = 0.0;
        $computedSgst = 0.0;
        $computedIgst = 0.0;

        foreach ($debitNote->items as $idx => $line) {
            $invItem = $line->product_id
                ? $invoiceItemsByProduct->get($line->product_id)?->first()
                : null;

            $qty = (float) $line->quantity;
            $rate = (float) $line->unit_cost;
            $taxable = round($qty * $rate, 2);

            $taxRate = (float) ($invItem?->tax_percent ?? $line->product?->tax_rate ?? 0);
            $lineTax = (float) $line->tax_amount;
            if ($taxRate <= 0 && $taxable > 0 && $lineTax > 0) {
                $taxRate = round(($lineTax / $taxable) * 100, 2);
            }
            if ($lineTax <= 0 && $taxRate > 0) {
                $lineTax = round($taxable * ($taxRate / 100), 2);
            }

            if ($isIntra) {
                $cgstAmt = round($lineTax / 2, 2);
                $sgstAmt = round($lineTax - $cgstAmt, 2);
                $igstAmt = 0.0;
                $cgstRate = round($taxRate / 2, 2);
                $sgstRate = round($taxRate / 2, 2);
                $igstRate = 0.0;
            } else {
                $cgstAmt = 0.0;
                $sgstAmt = 0.0;
                $igstAmt = $lineTax;
                $cgstRate = 0.0;
                $sgstRate = 0.0;
                $igstRate = $taxRate;
            }

            $computedCgst += $cgstAmt;
            $computedSgst += $sgstAmt;
            $computedIgst += $igstAmt;

            $unit = $line->uom?->code ?: ($line->product?->baseUom?->code ?: 'Pcs');
            $unitSet[$unit] = true;
            $totalQty += $qty;

            $discPct = (float) ($invItem?->purchase_discount_percent ?? 0);

            $lines[] = [
                'sr_no' => $idx + 1,
                'description' => $line->product?->name ?: ($line->description ?: 'Item'),
                'sub_description' => ($line->product && $line->description && $line->description !== $line->product->name) ? $line->description : '',
                'hsn_code' => $line->product?->hsn_code ?: '',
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

        $subtotal = (float) $debitNote->subtotal;
        $taxAmount = (float) $debitNote->tax_amount;
        $cgstTotal = round($computedCgst, 2);
        $sgstTotal = round($computedSgst, 2);
        $igstTotal = round($computedIgst, 2);
        if ($taxAmount > 0 && $cgstTotal == 0.0 && $sgstTotal == 0.0 && $igstTotal == 0.0) {
            if ($isIntra) {
                $cgstTotal = round($taxAmount / 2, 2);
                $sgstTotal = round($taxAmount - $cgstTotal, 2);
            } else {
                $igstTotal = $taxAmount;
            }
        }

        $grandTotal = (float) $debitNote->grand_total;
        $roundOff = (float) ($debitNote->round_off ?? 0);
        if (abs($roundOff) < 0.005) {
            $roundOff = round($grandTotal - ($subtotal + $taxAmount), 2);
            if (abs($roundOff) < 0.005) {
                $roundOff = 0.0;
            }
        }
        if ((float) ($debitNote->cgst_amount ?? 0) > 0 || (float) ($debitNote->sgst_amount ?? 0) > 0 || (float) ($debitNote->igst_amount ?? 0) > 0) {
            $cgstTotal = (float) $debitNote->cgst_amount;
            $sgstTotal = (float) $debitNote->sgst_amount;
            $igstTotal = (float) $debitNote->igst_amount;
        }

        $formatInrWords = static function (float $val): string {
            $words = DocumentExporter::numberToIndianWords($val);

            return 'INR ' . preg_replace('/^Rupees\s+/i', '', $words);
        };

        $billAddr = $invoice?->billingAddress;
        $shipAddr = $invoice?->shippingAddress;

        $buyerGstin = trim((string) ($billAddr?->gstin ?: ($supplier?->gstin ?: '')));
        $buyerPan = trim((string) ($supplier?->pan ?: (strlen($buyerGstin) >= 12 ? substr($buyerGstin, 2, 10) : '')));
        $buyerState = trim((string) ($billAddr?->state ?: ($supplier?->state ?: '')));
        $buyerStateCode = $gstCompliance->resolveStateCode($buyerState, $buyerGstin);

        $shipGstin = trim((string) ($shipAddr?->gstin ?: $buyerGstin));
        $shipPan = trim((string) ($supplier?->pan ?: (strlen($shipGstin) >= 12 ? substr($shipGstin, 2, 10) : '')));
        $shipState = trim((string) ($shipAddr?->state ?: ($supplier?->shipping_state ?: $buyerState)));
        $shipStateCode = $gstCompliance->resolveStateCode($shipState, $shipGstin);

        $buyer = [
            'name' => $supplier?->name ?? '—',
            'address' => trim((string) ($invoice?->billing_address ?: ($billAddr?->address ?: ($supplier?->address ?: '')))),
            'city' => trim((string) ($billAddr?->city ?: ($supplier?->city ?: ''))),
            'pincode' => trim((string) ($billAddr?->pincode ?: ($supplier?->pincode ?: ''))),
            'gstin' => $buyerGstin,
            'pan' => $buyerPan,
            'state' => $buyerState,
            'state_code' => $buyerStateCode,
            'contact_person' => trim((string) ($supplier?->contact_person ?: '')),
            'phone' => trim((string) ($billAddr?->phone ?: ($supplier?->phone ?: ''))),
            'email' => trim((string) ($supplier?->email ?: '')),
        ];

        $consignee = [
            'name' => $supplier?->name ?? '—',
            'address' => trim((string) ($invoice?->shipping_address ?: ($shipAddr?->address ?: ($supplier?->shipping_address ?: $buyer['address'])))),
            'city' => trim((string) ($shipAddr?->city ?: ($supplier?->shipping_city ?: $buyer['city']))),
            'pincode' => trim((string) ($shipAddr?->pincode ?: ($supplier?->shipping_pincode ?: $buyer['pincode']))),
            'gstin' => $shipGstin,
            'pan' => $shipPan,
            'state' => $shipState,
            'state_code' => $shipStateCode,
            'contact_person' => trim((string) ($shipAddr?->contact_person ?? ($supplier?->contact_person ?: ''))),
            'phone' => trim((string) ($shipAddr?->phone ?: ($supplier?->shipping_phone ?: $buyer['phone']))),
            'email' => trim((string) ($supplier?->email ?: '')),
        ];

        return [
            'debitNote' => $debitNote,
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

    protected function resolveTaxTypeForDebitNote(
        DebitNote $debitNote,
        ?PurchaseInvoice $invoice,
        ?Customer $supplier,
        ?Company $company
    ): string {
        if ($invoice && in_array($invoice->tax_type, ['intra', 'inter'], true)) {
            return $invoice->tax_type;
        }
        if ($invoice && (float) ($invoice->igst_amount ?? 0) > 0) {
            return 'inter';
        }

        $sellerState = GstTaxCalculationService::resolveSellerState($company);
        $supplierState = trim((string) ($supplier?->shipping_state ?: ($supplier?->state ?: '')));
        if ($sellerState !== '' && $supplierState !== '') {
            return GstTaxCalculationService::isIntraState($sellerState, $supplierState) ? 'intra' : 'inter';
        }

        $sellerGstin = trim((string) ($company?->gstin ?? ''));
        $buyerGstin = trim((string) ($supplier?->gstin ?? ''));
        if (strlen($sellerGstin) >= 2 && strlen($buyerGstin) >= 2 && ctype_digit(substr($sellerGstin, 0, 2)) && ctype_digit(substr($buyerGstin, 0, 2))) {
            return substr($sellerGstin, 0, 2) === substr($buyerGstin, 0, 2) ? 'intra' : 'inter';
        }

        return 'intra';
    }

    protected function eligibleInvoicesForSupplier(int $supplierId, ?int $companyId = null, string $search = '')
    {
        return PurchaseInvoice::query()
            ->with(['supplier:id,name', 'supplierPayments:id,purchase_invoice_id,amount,status'])
            ->where('supplier_id', $supplierId)
            ->where('status', '!=', 'cancelled')
            ->when($companyId, fn ($q) => $q->where(fn ($sub) => $sub
                ->where('company_id', $companyId)
                ->orWhereNull('company_id')))
            ->when($search !== '', function ($q) use ($search) {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $search);
                $like = '%' . $escaped . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('invoice_no', 'like', $like)
                        ->orWhere('invoice_number', 'like', $like)
                        ->orWhere('supplier_invoice_no', 'like', $like)
                        ->orWhere('supplier_invoice_number', 'like', $like)
                        ->orWhere('order_nos', 'like', $like)
                        ->orWhere('other_references', 'like', $like);
                });
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatInvoiceOption(PurchaseInvoice $invoice): array
    {
        $rawInvoiceNo = $invoice->getRawOriginal('invoice_no');
        $primaryNo = $invoice->invoice_no ?: ($rawInvoiceNo ?: ($invoice->invoice_number ?: ('#' . $invoice->id)));
        $supplierInvNo = $invoice->supplier_invoice_no ?: $invoice->supplier_invoice_number;
        $total = (float) ($invoice->grand_total ?? $invoice->total_amount ?? 0);
        $paid = (float) $invoice->supplierPayments
            ->where('status', '!=', 'cancelled')
            ->sum('amount');
        $outstanding = max(0.0, round($total - $paid, 2));
        $dateStr = $invoice->invoice_date?->format('d M Y') ?? '';

        $parts = [$primaryNo];
        if (filled($rawInvoiceNo) && strcasecmp(trim((string) $rawInvoiceNo), trim((string) $primaryNo)) !== 0) {
            $parts[] = trim((string) $rawInvoiceNo);
        }
        if (filled($supplierInvNo) && strcasecmp(trim((string) $supplierInvNo), trim((string) $primaryNo)) !== 0) {
            $parts[] = 'Ref: ' . trim((string) $supplierInvNo);
        }
        if (filled($invoice->invoice_number) && strcasecmp(trim((string) $invoice->invoice_number), trim((string) $primaryNo)) !== 0) {
            $parts[] = 'Int: ' . trim((string) $invoice->invoice_number);
        }
        if ($dateStr !== '') {
            $parts[] = $dateStr;
        }
        $parts[] = 'Total: ₹' . number_format($total, 2);
        $parts[] = 'Bal: ₹' . number_format($outstanding, 2);

        return [
            'id' => (string) $invoice->id,
            'invoice_no' => $primaryNo,
            'invoice_number' => $invoice->invoice_number,
            'supplier_invoice_no' => $supplierInvNo,
            'invoice_date' => $invoice->invoice_date?->format('Y-m-d'),
            'grand_total' => $total,
            'outstanding_amount' => $outstanding,
            'status' => $invoice->status,
            'label' => implode(' · ', $parts),
        ];
    }
}
