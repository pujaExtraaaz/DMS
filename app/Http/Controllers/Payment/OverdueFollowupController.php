<?php

namespace App\Http\Controllers\Payment;

use App\Domains\Master\Models\Customer;
use App\Domains\Payment\Models\InvoiceOverdueFollowup;
use App\Domains\Payment\Models\InvoiceOverdueFollowupEntry;
use App\Domains\Payment\Services\OverdueFollowupService;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Sales\InvoiceController;
use App\Support\Traits\SortableAndSearchable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OverdueFollowupController extends Controller
{
    use SortableAndSearchable;

    public function __construct(
        protected OverdueFollowupService $overdueFollowupService,
    ) {}

    public function index(Request $request): View
    {
        $this->overdueFollowupService->sync();

        $query = InvoiceOverdueFollowup::query()
            ->with(['customer', 'salesperson', 'invoice'])
            ->where('status', '!=', InvoiceOverdueFollowup::STATUS_CLOSED)
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->filled('salesperson_id'), fn ($q) => $q->where('salesperson_id', $request->salesperson_id))
            ->when($request->filled('escalation_level'), fn ($q) => $q->where('escalation_level', $request->escalation_level))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('invoice_no'), function ($q) use ($request) {
                $q->whereHas('invoice', fn ($i) => $i->where('invoice_no', 'like', '%'.$request->invoice_no.'%'));
            })
            ->when($request->filled('overdue_days_min'), fn ($q) => $q->where('overdue_days', '>=', (int) $request->overdue_days_min))
            ->when($request->filled('overdue_days_max'), fn ($q) => $q->where('overdue_days', '<=', (int) $request->overdue_days_max))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('due_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('due_date', '<=', $request->date_to));

        $this->applySearch(
            $query,
            $request->input('search'),
            [],
            [
                'customer' => ['name', 'code', 'phone'],
                'invoice' => ['invoice_no'],
                'salesperson' => ['name'],
            ]
        );

        $rows = $query->orderByDesc('overdue_days')->orderBy('due_date')->paginate(25)->withQueryString();

        return view('payments.overdue-followups.index', [
            'rows' => $rows,
            'customers' => Customer::query()->where('is_active', true)->debtors()->orderBy('name')->get(['id', 'name']),
            'salespeople' => InvoiceController::getSalespersons(),
            'escalationLevels' => InvoiceOverdueFollowup::LEVELS,
            'statuses' => InvoiceOverdueFollowup::STATUSES,
            'filters' => $request->only([
                'search', 'customer_id', 'invoice_no', 'salesperson_id',
                'overdue_days_min', 'overdue_days_max', 'escalation_level',
                'status', 'date_from', 'date_to',
            ]),
        ]);
    }

    public function show(InvoiceOverdueFollowup $followup): View
    {
        $this->overdueFollowupService->upsertForInvoice($followup->invoice()->with('customer')->firstOrFail());
        $followup->refresh()->load([
            'customer',
            'salesperson',
            'invoice',
            'entries.recorder',
        ]);

        return view('payments.overdue-followups.show', [
            'followup' => $followup,
            'modes' => InvoiceOverdueFollowupEntry::MODES,
        ]);
    }

    public function storeEntry(Request $request, InvoiceOverdueFollowup $followup): RedirectResponse
    {
        if ($followup->status === InvoiceOverdueFollowup::STATUS_CLOSED) {
            return $this->flashError('This overdue follow-up is closed.', 'overdue-followups.show', ['followup' => $followup]);
        }

        $validated = $request->validate([
            'person_spoken_to' => 'required|string|max:255',
            'mobile_number' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'discussion' => 'required|string|max:5000',
            'promised_payment_date' => 'nullable|date',
            'remarks' => 'nullable|string|max:2000',
            'follow_up_mode' => 'required|in:call,whatsapp,email,visit,other',
            'followed_up_at' => 'nullable|date',
            'next_follow_up_at' => 'nullable|date',
        ]);

        $this->overdueFollowupService->recordEntry($followup, $validated, $request->user());

        return $this->flashSuccess('Follow-up recorded.', 'overdue-followups.show', ['followup' => $followup]);
    }
}
