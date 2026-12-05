@extends('layouts.dms')
@section('title', $item->exists ? 'Edit Designation' : 'Create Designation')
@section('content')
@php
    $allDepartments = collect($departments ?? [])->map(fn ($d) => [
        'id' => (string) $d->id,
        'name' => $d->name,
        'company_id' => $d->company_id ? (string) $d->company_id : '',
    ])->values()->all();
    $employeeOptions = collect($employees ?? [])->values()->all();
    $selectedIds = collect(old('employee_ids', $assignedEmployeeIds ?? []))->map(fn ($id) => (string) $id)->values()->all();
@endphp
<x-ui.page-header :title="$item->exists ? 'Edit Designation' : 'Create Designation'">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('hrms.designations.index')">Back</x-ui.button>
    </x-slot>
</x-ui.page-header>

<x-ui.card>
    <form
        method="POST"
        action="{{ $item->exists ? route('hrms.designations.update', $item) : route('hrms.designations.store') }}"
        class="space-y-4 max-w-xl"
        x-data="designationForm({
            departments: @js($allDepartments),
            companyId: @js((string) old('company_id', $item->company_id ?? '')),
            departmentId: @js((string) old('department_id', $item->department_id ?? '')),
            employees: @js($employeeOptions),
            selectedIds: @js($selectedIds),
        })"
    >
        @csrf
        @if($item->exists) @method('PUT') @endif

        <div>
            <label for="company_id" class="mb-1 block text-sm font-medium text-gray-700">Company</label>
            <select
                id="company_id"
                name="company_id"
                x-model="companyId"
                @change="onCompanyChange()"
                class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="">—</option>
                @foreach($companies as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        <div x-show="companyId" x-cloak>
            <label for="department_id" class="mb-1 block text-sm font-medium text-gray-700">
                Department <span class="text-xs font-normal text-slate-400">(optional)</span>
            </label>
            <select
                id="department_id"
                name="department_id"
                x-model="departmentId"
                class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="">—</option>
                <template x-for="dept in filteredDepartments" :key="dept.id">
                    <option :value="dept.id" x-text="dept.name" :selected="String(departmentId) === String(dept.id)"></option>
                </template>
            </select>
            <p class="mt-1 text-xs text-slate-500" x-show="filteredDepartments.length === 0">No active departments for this company.</p>
            @error('department_id')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <x-ui.input name="name" label="Name" :value="old('name', $item->name)" required />
        <x-ui.input name="code" label="Code" :value="old('code', $item->code)" />

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">
                Assign Employees <span class="text-xs font-normal text-slate-400">(optional)</span>
            </label>
            <p class="mb-2 text-xs text-slate-500">Search and select employees to link to this designation.</p>

            <template x-for="id in selectedIds" :key="'emp-hidden-' + id">
                <input type="hidden" name="employee_ids[]" :value="id">
            </template>

            <div class="relative" @click.outside="empOpen = false">
                <div class="flex min-h-[42px] flex-wrap items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 shadow-xs focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500">
                    <template x-for="emp in selectedEmployees" :key="'chip-' + emp.id">
                        <span class="inline-flex items-center gap-1 rounded-md bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-800">
                            <span x-text="emp.label"></span>
                            <button type="button" @click="removeEmployee(emp.id)" class="text-indigo-500 hover:text-indigo-800" title="Remove">&times;</button>
                        </span>
                    </template>
                    <input
                        type="text"
                        x-model="empQuery"
                        @focus="empOpen = true"
                        @input="empOpen = true"
                        placeholder="Search employees..."
                        class="min-w-[140px] flex-1 border-0 bg-transparent p-1 text-sm text-slate-800 placeholder:text-slate-400 focus:ring-0"
                    >
                </div>

                <div
                    x-show="empOpen"
                    x-cloak
                    class="absolute z-40 mt-1 max-h-56 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-lg"
                >
                    <template x-for="emp in filteredEmployees" :key="'opt-' + emp.id">
                        <button
                            type="button"
                            @click="toggleEmployee(emp.id)"
                            class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-indigo-50"
                            :class="selectedIds.includes(String(emp.id)) ? 'bg-indigo-50 text-indigo-900 font-semibold' : 'text-slate-700'"
                        >
                            <span x-text="emp.label"></span>
                            <span x-show="selectedIds.includes(String(emp.id))" class="text-xs text-indigo-600">Selected</span>
                        </button>
                    </template>
                    <p x-show="filteredEmployees.length === 0" class="px-3 py-3 text-center text-xs text-slate-500">No matching employees</p>
                </div>
            </div>
            @error('employee_ids')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
            @error('employee_ids.*')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true)) class="rounded border-gray-300 text-indigo-600">
            Active
        </label>

        <x-ui.button type="submit" variant="primary">Save</x-ui.button>
    </form>
</x-ui.card>
@endsection

@push('scripts')
<script>
function designationForm(config) {
    return {
        departments: Array.isArray(config.departments) ? config.departments : [],
        companyId: String(config.companyId || ''),
        departmentId: String(config.departmentId || ''),
        employees: Array.isArray(config.employees) ? config.employees : [],
        selectedIds: (Array.isArray(config.selectedIds) ? config.selectedIds : []).map(String),
        empQuery: '',
        empOpen: false,
        get filteredDepartments() {
            const company = String(this.companyId || '');
            if (!company) return [];
            return this.departments.filter((d) => !d.company_id || String(d.company_id) === company);
        },
        get selectedEmployees() {
            return this.employees.filter((e) => this.selectedIds.includes(String(e.id)));
        },
        get filteredEmployees() {
            const q = (this.empQuery || '').toLowerCase().trim();
            if (!q) return this.employees;
            return this.employees.filter((e) => String(e.label || '').toLowerCase().includes(q));
        },
        onCompanyChange() {
            const stillValid = this.filteredDepartments.some((d) => String(d.id) === String(this.departmentId));
            if (!stillValid) this.departmentId = '';
        },
        toggleEmployee(id) {
            const key = String(id);
            if (this.selectedIds.includes(key)) {
                this.selectedIds = this.selectedIds.filter((x) => x !== key);
            } else {
                this.selectedIds = [...this.selectedIds, key];
            }
            this.empQuery = '';
        },
        removeEmployee(id) {
            const key = String(id);
            this.selectedIds = this.selectedIds.filter((x) => x !== key);
        },
    };
}
</script>
@endpush
