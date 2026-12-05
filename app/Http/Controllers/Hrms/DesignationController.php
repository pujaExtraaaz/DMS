<?php

namespace App\Http\Controllers\Hrms;

use App\Domains\Hrms\Models\Department;
use App\Domains\Hrms\Models\Designation;
use App\Domains\Hrms\Models\Employee;
use App\Domains\Organization\Models\Company;
use App\Http\Controllers\Controller;
use App\Support\Traits\SortableAndSearchable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DesignationController extends Controller
{
    use SortableAndSearchable;

    public function index(Request $request): View
    {
        $query = Designation::query()->with(['company', 'department'])->withCount('employees');

        $this->applySearch(
            $query,
            $request->input('search'),
            ['name', 'code'],
            ['company' => ['name'], 'department' => ['name']]
        );

        $allowedSorts = [
            'name' => 'name',
            'code' => 'code',
            'is_active' => 'is_active',
            'employees_count' => 'employees_count',
            'company' => function ($q, $dir) {
                $q->leftJoin('companies', 'designations.company_id', '=', 'companies.id')
                  ->orderBy('companies.name', $dir)
                  ->select('designations.*');
            },
            'department' => function ($q, $dir) {
                $q->leftJoin('departments', 'designations.department_id', '=', 'departments.id')
                  ->orderBy('departments.name', $dir)
                  ->select('designations.*');
            },
        ];

        $sortData = $this->applySorting(
            $query,
            $request,
            $allowedSorts,
            defaultSort: 'name',
            defaultDirection: 'asc'
        );

        $items = $query->paginate(15)->withQueryString();

        return view('hrms.designations.index', [
            'items' => $items,
            'filters' => $request->only(['search']),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function create(): View
    {
        $defaultCompanyId = auth()->user()?->company_id ?? Company::defaultCompanyId();

        return view('hrms.designations.form', [
            'item' => new Designation(['is_active' => true, 'company_id' => $defaultCompanyId]),
            'companies' => Company::orderBy('name')->get(),
            'departments' => $this->allActiveDepartments(),
            'employees' => $this->employeeOptions($defaultCompanyId),
            'assignedEmployeeIds' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            $designation = Designation::create($data);
            $this->syncEmployees($designation, $request->input('employee_ids', []));
        });

        return $this->flashSuccess('Designation created.', 'hrms.designations.index');
    }

    public function quickStore(Request $request)
    {
        $item = Designation::create($this->validated($request));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'id' => $item->id,
                'name' => $item->name,
            ]);
        }

        return $this->flashSuccess('Designation created.', 'hrms.designations.index');
    }

    public function edit(Designation $designation): View
    {
        $designation->load('employees:id,designation_id');

        return view('hrms.designations.form', [
            'item' => $designation,
            'companies' => Company::orderBy('name')->get(),
            'departments' => $this->allActiveDepartments(),
            'employees' => $this->employeeOptions($designation->company_id),
            'assignedEmployeeIds' => $designation->employees->pluck('id')->map(fn ($id) => (string) $id)->all(),
        ]);
    }

    public function update(Request $request, Designation $designation): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $designation, $data) {
            $designation->update($data);
            $this->syncEmployees($designation, $request->input('employee_ids', []));
        });

        return $this->flashSuccess('Designation updated.', 'hrms.designations.index');
    }

    public function destroy(Designation $designation): RedirectResponse
    {
        if ($designation->employees()->exists()) {
            return $this->flashError('Cannot delete designation because employees are currently assigned to it. Reassign them first.');
        }

        $designation->delete();

        return $this->flashSuccess('Designation deleted.', 'hrms.designations.index');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'company_id' => 'nullable|exists:companies,id',
            'department_id' => 'nullable|exists:departments,id',
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:30',
            'is_active' => 'boolean',
            'employee_ids' => 'nullable|array',
            'employee_ids.*' => 'integer|exists:employees,id',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['company_id'] = $data['company_id'] ?? auth()->user()?->company_id;
        $data['department_id'] = $data['department_id'] ?: null;
        unset($data['employee_ids']);

        if ($data['department_id'] && $data['company_id']) {
            $belongs = Department::query()
                ->whereKey($data['department_id'])
                ->where(function ($q) use ($data) {
                    $q->where('company_id', $data['company_id'])->orWhereNull('company_id');
                })
                ->exists();
            if (! $belongs) {
                $data['department_id'] = null;
            }
        }

        return $data;
    }

    /**
     * @param  list<int|string>|mixed  $employeeIds
     */
    protected function syncEmployees(Designation $designation, mixed $employeeIds): void
    {
        $ids = collect(is_array($employeeIds) ? $employeeIds : [])
            ->filter(fn ($id) => filled($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($designation->exists) {
            Employee::query()
                ->where('designation_id', $designation->id)
                ->when($ids->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $ids))
                ->update(['designation_id' => null]);
        }

        if ($ids->isEmpty()) {
            return;
        }

        Employee::query()
            ->whereIn('id', $ids)
            ->update(['designation_id' => $designation->id]);
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{id: string, label: string}>
     */
    protected function employeeOptions(?int $companyId = null)
    {
        return Employee::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name', 'employee_code'])
            ->map(fn (Employee $e) => [
                'id' => (string) $e->id,
                'label' => trim($e->name.($e->employee_code ? ' ('.$e->employee_code.')' : '')),
            ])
            ->values();
    }

    protected function allActiveDepartments()
    {
        return Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'company_id']);
    }
}
