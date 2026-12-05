@extends('layouts.dms')
@section('title', 'Employees')
@section('content')
<x-ui.page-header title="Employees">
<x-slot name="actions">
<x-ui.export-menu />
<x-ui.button variant="primary" :href="route('hrms.employees.create')">Add Employee</x-ui.button>
</x-slot>
</x-ui.page-header>
<div id="listing-container" data-dynamic-container>
    <x-ui.card>
        <x-ui.table-toolbar
            placeholder="Search Employees By Name, Code, Email..."
            :searchValue="request('search')"
            :resetUrl="route('hrms.employees.index')"
        >
            <x-slot name="filters">
                <div class="min-w-[140px] shrink-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
                    <select name="status" data-dynamic-filter data-no-search class="box-border h-9 w-full min-w-[140px] rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        <option value="">All Statuses</option>
                        @foreach(['active', 'probation', 'notice_period', 'resigned', 'terminated'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[140px] shrink-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Branch</label>
                    <select name="branch_id" data-dynamic-filter class="box-border h-9 w-full min-w-[140px] rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[140px] shrink-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Department</label>
                    <select name="department_id" data-dynamic-filter class="box-border h-9 w-full min-w-[140px] rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
            </x-slot>
        </x-ui.table-toolbar>

        <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50"><tr>
        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Photo</th>
        <x-ui.sortable-th column="employee_code" :current-sort="$sort" :current-direction="$direction">Code</x-ui.sortable-th>
        <x-ui.sortable-th column="name" :current-sort="$sort" :current-direction="$direction">Name</x-ui.sortable-th>
        <x-ui.sortable-th column="department" :current-sort="$sort" :current-direction="$direction">Dept</x-ui.sortable-th>
        <x-ui.sortable-th column="designation" :current-sort="$sort" :current-direction="$direction">Designation</x-ui.sortable-th>
        <x-ui.sortable-th column="branch" :current-sort="$sort" :current-direction="$direction">Branch</x-ui.sortable-th>
        <x-ui.sortable-th column="status" :current-sort="$sort" :current-direction="$direction">Status</x-ui.sortable-th>
        <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Actions</th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse($items as $item)
        @php
            $photoSrc = $item->photo_path
                ? route('hrms.employees.photo', $item)
                : asset('images/4205906.png');
        @endphp
        <tr class="hover:bg-slate-50">
        <td class="px-3 py-2">
            <img src="{{ $photoSrc }}" alt="{{ $item->name }}" class="h-10 w-10 rounded-full border border-slate-200 object-cover bg-slate-50">
        </td>
        <td class="px-3 py-2 font-mono text-xs">{{ $item->employee_code }}</td>
        <td class="px-3 py-2 font-medium">{{ $item->name }} @if($item->is_salesperson)<x-ui.badge>Sales</x-ui.badge>@endif</td>
        <td class="px-3 py-2">{{ $item->department?->name }}</td>
        <td class="px-3 py-2">{{ $item->designation?->name ?: '—' }}</td>
        <td class="px-3 py-2">{{ $item->branch?->name }}</td>
        <td class="px-3 py-2">
            <x-ui.badge :variant="$item->status === 'active' ? 'success' : 'secondary'">{{ ucfirst(str_replace('_', ' ', $item->status)) }}</x-ui.badge>
        </td>
        <td class="px-3 py-2 text-right whitespace-nowrap">
            <div class="inline-flex flex-nowrap items-center justify-end gap-1">
                <x-ui.button variant="secondary" size="sm" :href="route('hrms.employees.show', $item)">View</x-ui.button>
                <x-ui.button variant="secondary" size="sm" :href="route('hrms.employees.edit', $item)">Edit</x-ui.button>
            </div>
        </td>
        </tr>
        @empty
        <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">No employees found.</td></tr>
        @endforelse
        </tbody></table></div>
        <div class="mt-4">{{ $items->links() }}</div>
    </x-ui.card>
</div>
@endsection
