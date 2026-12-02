<?php

namespace App\Http\Controllers\Hrms;

use App\Domains\Hrms\Models\VisitorRegister;
use App\Domains\Organization\Models\Company;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VisitorRegisterController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeView();

        $query = VisitorRegister::query()
            ->with(['creator'])
            ->when(auth()->user()?->company_id, fn ($q) => $q->where('company_id', auth()->user()->company_id));

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $search).'%';
            $query->where(function ($q) use ($like) {
                $q->where('visitor_number', 'like', $like)
                    ->orWhere('visitor_name', 'like', $like)
                    ->orWhere('mobile', 'like', $like);
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('visit_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('visit_date', '<=', $request->input('date_to'));
        }
        if ($request->filled('time_in')) {
            $query->whereTime('time_in', '>=', $request->input('time_in'));
        }
        if ($request->filled('time_out')) {
            $query->whereNotNull('time_out')->whereTime('time_out', '<=', $request->input('time_out'));
        }

        $visitors = $query->latest('visit_date')->latest('time_in')->paginate(20)->withQueryString();

        return view('hrms.visitor-register.index', [
            'visitors' => $visitors,
            'filters' => $request->only(['search', 'date_from', 'date_to', 'time_in', 'time_out']),
            'canCreate' => $this->canCreate(),
            'canEdit' => $this->canEdit(),
            'canDelete' => $this->canDelete(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeCreate();

        return view('hrms.visitor-register.form', [
            'item' => new VisitorRegister([
                'visit_date' => now()->toDateString(),
                'time_in' => now()->format('H:i'),
                'visitor_number' => $this->nextVisitorNumber(),
            ]),
            'returnQuery' => $request->query(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeCreate();
        $data = $this->validated($request);
        $data['company_id'] = auth()->user()?->company_id ?? Company::resolveCurrent()?->id;
        $data['branch_id'] = auth()->user()?->branch_id;
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();
        if (empty($data['visitor_number'])) {
            $data['visitor_number'] = $this->nextVisitorNumber();
        }

        VisitorRegister::create($data);

        return redirect()
            ->route('hrms.visitor-register.index', $request->query())
            ->with('success', 'Visitor registered successfully.');
    }

    public function show(Request $request, VisitorRegister $visitorRegister): View
    {
        $this->authorizeView();
        $this->assertCompanyScope($visitorRegister);
        $visitorRegister->load(['creator', 'updater']);

        return view('hrms.visitor-register.show', [
            'item' => $visitorRegister,
            'canEdit' => $this->canEdit(),
            'canDelete' => $this->canDelete(),
            'returnQuery' => $request->only(['search', 'date_from', 'date_to', 'time_in', 'time_out', 'page']),
        ]);
    }

    public function edit(Request $request, VisitorRegister $visitorRegister): View
    {
        $this->authorizeEdit();
        $this->assertCompanyScope($visitorRegister);

        return view('hrms.visitor-register.form', [
            'item' => $visitorRegister,
            'returnQuery' => $request->only(['search', 'date_from', 'date_to', 'time_in', 'time_out', 'page']),
        ]);
    }

    public function update(Request $request, VisitorRegister $visitorRegister): RedirectResponse
    {
        $this->authorizeEdit();
        $this->assertCompanyScope($visitorRegister);
        $data = $this->validated($request, $visitorRegister);
        $data['updated_by'] = auth()->id();
        $visitorRegister->update($data);

        return redirect()
            ->route('hrms.visitor-register.index', $request->query())
            ->with('success', 'Visitor record updated.');
    }

    public function destroy(Request $request, VisitorRegister $visitorRegister): RedirectResponse
    {
        $this->authorizeDelete();
        $this->assertCompanyScope($visitorRegister);
        $visitorRegister->delete();

        return redirect()
            ->route('hrms.visitor-register.index', $request->query())
            ->with('success', 'Visitor record archived.');
    }

    protected function validated(Request $request, ?VisitorRegister $existing = null): array
    {
        $data = $request->validate([
            'visitor_number' => 'nullable|string|max:40|unique:visitor_registers,visitor_number,'.($existing?->id ?? 'NULL'),
            'visitor_name' => 'required|string|max:255',
            'mobile' => 'required|string|max:20',
            'visit_date' => 'required|date',
            'time_in' => 'required|date_format:H:i',
            'time_out' => 'nullable|date_format:H:i',
            'reason' => 'required|string|max:255',
            'person_to_meet' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:2000',
        ]);

        if (! empty($data['time_out']) && $data['time_out'] < $data['time_in']) {
            throw ValidationException::withMessages([
                'time_out' => 'Time Out cannot be earlier than Time In.',
            ]);
        }

        return $data;
    }

    protected function nextVisitorNumber(): string
    {
        $prefix = 'VIS-'.now()->format('ymd').'-';
        $last = VisitorRegister::withTrashed()
            ->where('visitor_number', 'like', $prefix.'%')
            ->orderByDesc('visitor_number')
            ->value('visitor_number');

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', $last, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    protected function assertCompanyScope(VisitorRegister $visitor): void
    {
        $companyId = auth()->user()?->company_id;
        if ($companyId && $visitor->company_id && (int) $visitor->company_id !== (int) $companyId) {
            abort(403);
        }
    }

    protected function isPrivileged(): bool
    {
        return auth()->user()?->hasAnyRole(['super-admin', 'client-admin']) ?? false;
    }

    protected function authorizeView(): void
    {
        abort_unless($this->isPrivileged() || auth()->user()?->can('visitor_register.view') || auth()->user()?->can('visitor_register.manage') || auth()->user()?->can('hrms.view'), 403);
    }

    protected function authorizeCreate(): void
    {
        abort_unless($this->canCreate(), 403);
    }

    protected function authorizeEdit(): void
    {
        abort_unless($this->canEdit(), 403);
    }

    protected function authorizeDelete(): void
    {
        abort_unless($this->canDelete(), 403);
    }

    protected function canCreate(): bool
    {
        return $this->isPrivileged() || auth()->user()?->can('visitor_register.create') || auth()->user()?->can('visitor_register.manage') || auth()->user()?->can('hrms.create');
    }

    protected function canEdit(): bool
    {
        return $this->isPrivileged() || auth()->user()?->can('visitor_register.edit') || auth()->user()?->can('visitor_register.manage') || auth()->user()?->can('hrms.edit');
    }

    protected function canDelete(): bool
    {
        return $this->isPrivileged() || auth()->user()?->can('visitor_register.delete') || auth()->user()?->can('visitor_register.manage') || auth()->user()?->can('hrms.manage');
    }
}
