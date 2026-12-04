<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Company;
use App\Domains\Sales\Models\ProformaInvoice;
use App\Domains\Sales\Services\ProformaInvoiceService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Traits\SortableAndSearchable;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProformaInvoiceController extends Controller
{
    use SortableAndSearchable;

    public function __construct(
        protected ProformaInvoiceService $proformaInvoiceService,
    ) {}

    public function index(Request $request): View
    {
        $companyId = $request->user()?->company_id ?? Company::defaultCompanyId();

        $query = ProformaInvoice::query()
            ->with(['customer', 'salesperson', 'convertedInvoice'])
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('invoice_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('invoice_date', '<=', $request->date_to));

        $this->applySearch(
            $query,
            $request->input('search'),
            ['proforma_no', 'reference_no', 'order_no'],
            ['customer' => ['name', 'code']]
        );

        $sortData = $this->applySorting(
            $query,
            $request,
            ['proforma_no', 'invoice_date', 'grand_total', 'status', 'created_at'],
            defaultSort: 'invoice_date',
            defaultDirection: 'desc'
        );

        return view('sales.proforma-invoices.index', [
            'items' => $query->paginate(15)->withQueryString(),
            'search' => $request->string('search'),
            'status' => $request->string('status'),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function create(Request $request): View
    {
        return view('sales.proforma-invoices.form', $this->formPayload($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $proforma = $this->proformaInvoiceService->create($validated, $request->user());

        return $this->flashSuccess(
            "Proforma Invoice {$proforma->proforma_no} created.",
            'proforma-invoices.show',
            ['proformaInvoice' => $proforma]
        );
    }

    public function show(ProformaInvoice $proformaInvoice): View
    {
        $proformaInvoice->load([
            'company',
            'customer',
            'salesperson',
            'items.product',
            'items.uom',
            'convertedInvoice',
            'creator',
        ]);

        return view('sales.proforma-invoices.show', [
            'proforma' => $proformaInvoice,
        ]);
    }

    public function edit(Request $request, ProformaInvoice $proformaInvoice): View|RedirectResponse
    {
        if (! $proformaInvoice->canEdit()) {
            return redirect()->route('proforma-invoices.show', $proformaInvoice)
                ->with('error', 'Converted or cancelled Proforma Invoices cannot be edited.');
        }

        $proformaInvoice->load(['customer', 'items.product', 'items.uom']);

        return view('sales.proforma-invoices.form', array_merge(
            $this->formPayload($request),
            ['proforma' => $proformaInvoice]
        ));
    }

    public function update(Request $request, ProformaInvoice $proformaInvoice): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $proforma = $this->proformaInvoiceService->update($proformaInvoice, $validated, $request->user());

        return $this->flashSuccess(
            "Proforma Invoice {$proforma->proforma_no} updated.",
            'proforma-invoices.show',
            ['proformaInvoice' => $proforma]
        );
    }

    public function preview(Request $request, ProformaInvoice $proformaInvoice): View
    {
        $proformaInvoice->load(['company', 'customer', 'salesperson', 'items.product', 'items.uom']);
        $company = $proformaInvoice->company ?? Company::resolveCurrent() ?? Company::query()->first();

        return view('sales.proforma-invoices.preview', [
            'proforma' => $proformaInvoice,
            'company' => $company,
            'autoPrint' => $request->boolean('auto_print'),
            'isPdf' => false,
        ]);
    }

    public function pdf(Request $request, ProformaInvoice $proformaInvoice): Response
    {
        $proformaInvoice->load(['company', 'customer', 'salesperson', 'items.product', 'items.uom']);
        $company = $proformaInvoice->company ?? Company::resolveCurrent() ?? Company::query()->first();

        $pdf = Pdf::loadView('sales.proforma-invoices.preview', [
            'proforma' => $proformaInvoice,
            'company' => $company,
            'autoPrint' => false,
            'isPdf' => true,
        ])->setPaper('a4', 'portrait');

        $filename = 'Proforma-Invoice-' . $proformaInvoice->proforma_no . '.pdf';

        return $request->boolean('stream')
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }

    public function issue(ProformaInvoice $proformaInvoice): RedirectResponse
    {
        $this->proformaInvoiceService->issue($proformaInvoice);

        return $this->flashSuccess(
            "Proforma Invoice {$proformaInvoice->proforma_no} marked as Issued.",
            'proforma-invoices.show',
            ['proformaInvoice' => $proformaInvoice]
        );
    }

    public function cancel(ProformaInvoice $proformaInvoice): RedirectResponse
    {
        $this->proformaInvoiceService->cancel($proformaInvoice);

        return $this->flashSuccess(
            "Proforma Invoice {$proformaInvoice->proforma_no} cancelled.",
            'proforma-invoices.show',
            ['proformaInvoice' => $proformaInvoice]
        );
    }

    public function destroy(Request $request, ProformaInvoice $proformaInvoice): RedirectResponse
    {
        $user = $request->user();
        if ($user && ! $user->hasAnyRole(['super-admin', 'owner', 'client-admin']) &&
            ! $user->can('sales.delete') &&
            ! $user->can('sales.manage') &&
            ! $user->can('invoices.manage')) {
            return back()->with('error', 'Unauthorized: You do not have permission to delete Proforma Invoices.');
        }

        if ($proformaInvoice->status === ProformaInvoice::STATUS_CONVERTED) {
            return back()->with('error', 'Cannot delete a Proforma Invoice that has been converted to a Tax Invoice.');
        }

        $no = $proformaInvoice->proforma_no;
        $proformaInvoice->delete();

        return $this->flashSuccess("Proforma Invoice {$no} deleted.", 'proforma-invoices.index');
    }

    public function convert(Request $request, ProformaInvoice $proformaInvoice): RedirectResponse
    {
        $invoice = $this->proformaInvoiceService->convertToTaxInvoice($proformaInvoice, $request->user());

        return $this->flashSuccess(
            "Converted {$proformaInvoice->proforma_no} to Tax Invoice {$invoice->invoice_no}.",
            'invoices.show',
            ['invoice' => $invoice]
        );
    }

    protected function validatePayload(Request $request): array
    {
        return $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            'salesperson_id' => 'nullable|integer|exists:users,id',
            'invoice_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:invoice_date',
            'price_type' => 'nullable|in:exclusive,inclusive',
            'tax_type' => 'nullable|in:intra,inter',
            'status' => 'nullable|in:draft,issued',
            'customer_gstin' => 'nullable|string|max:30',
            'customer_pan' => 'nullable|string|max:20',
            'place_of_supply_state' => 'nullable|string|max:100',
            'delivery_state' => 'nullable|string|max:100',
            'billing_address_id' => 'nullable|integer',
            'shipping_address_id' => 'nullable|integer',
            'billing_address' => 'nullable|string',
            'shipping_address' => 'nullable|string',
            'reference_no' => 'nullable|string|max:100',
            'order_no' => 'nullable|string|max:100',
            'other_references' => 'nullable|string|max:150',
            'payment_terms' => 'nullable|string|max:150',
            'credit_days' => 'nullable|integer|min:0',
            'terms_of_delivery' => 'nullable|string',
            'terms_and_conditions' => 'nullable|string',
            'notes' => 'nullable|string',
            'universal_discount_type' => 'nullable|in:percent,amount',
            'universal_discount_value' => 'nullable|numeric|min:0',
            'round_off' => 'nullable|numeric',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer|exists:products,id',
            'items.*.is_general' => 'nullable|boolean',
            'items.*.description' => 'nullable|string|max:500',
            'items.*.uom_id' => 'nullable|integer|exists:uoms,id',
            'items.*.hsn_code' => 'nullable|string|max:30',
            'items.*.batch_no' => 'nullable|string|max:80',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_type' => 'nullable|in:percent,amount',
            'items.*.discount_value' => 'nullable|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.price_type' => 'nullable|in:exclusive,inclusive',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formPayload(Request $request): array
    {
        $companyId = $request->user()?->company_id ?? Company::defaultCompanyId();
        $company = Company::query()->find($companyId) ?? Company::resolveCurrent() ?? Company::query()->first();

        return [
            'company' => $company,
            'customers' => Customer::query()
                ->where('is_active', true)
                ->when($companyId, fn ($q) => $q->where(fn ($sub) => $sub->where('company_id', $companyId)->orWhereNull('company_id')))
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'phone', 'gstin', 'pan', 'state', 'address', 'shipping_address', 'payment_terms', 'credit_days', 'salesperson_id']),
            'products' => Product::query()
                ->with('baseUom:id,name,code')
                ->where('is_active', true)
                ->when($companyId, fn ($q) => $q->where(fn ($sub) => $sub->where('company_id', $companyId)->orWhereNull('company_id')))
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'hsn_code', 'base_uom_id', 'selling_price', 'tax_rate', 'selling_discount_type', 'selling_discount_value', 'image_path']),
            'uoms' => Uom::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'salespersons' => User::query()->orderBy('name')->get(['id', 'name']),
        ];
    }
}
