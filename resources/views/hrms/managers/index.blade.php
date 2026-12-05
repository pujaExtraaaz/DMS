@extends('layouts.dms')
@section('title', 'Managers')
@section('content')
<x-ui.page-header title="Managers" description="Managers who can be assigned on other employee records">
    <x-slot name="actions">
        <x-ui.button variant="primary" href="{{ route('hrms.managers.create') }}">Add Manager</x-ui.button>
    </x-slot>
</x-ui.page-header>

<div id="listing-container" data-dynamic-container>
    <x-ui.card>
        <x-ui.table-toolbar
            search-placeholder="Search Managers By Name, Code, Email, Phone..."
            :search="request('search')"
            :reset-url="route('hrms.managers.index')"
        >
            <x-slot name="filters">
                <div class="min-w-[140px] shrink-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Department</label>
                    <select
                        name="department_id"
                        data-dynamic-filter
                        class="box-border h-9 w-full min-w-[140px] rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-[140px] shrink-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Branch</label>
                    <select
                        name="branch_id"
                        data-dynamic-filter
                        class="box-border h-9 w-full min-w-[140px] rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-[140px] shrink-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Joining From</label>
                    <input
                        type="date"
                        name="joining_from"
                        value="{{ request('joining_from') }}"
                        data-dynamic-filter
                        class="box-border h-9 w-full min-w-[140px] rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                </div>
                <div class="min-w-[140px] shrink-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Joining To</label>
                    <input
                        type="date"
                        name="joining_to"
                        value="{{ request('joining_to') }}"
                        data-dynamic-filter
                        class="box-border h-9 w-full min-w-[140px] rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                </div>
            </x-slot>
        </x-ui.table-toolbar>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Photo</th>
                        <x-ui.sortable-th column="name" :current-sort="$sort ?? 'name'" :current-direction="$direction ?? 'asc'">Name</x-ui.sortable-th>
                        <x-ui.sortable-th column="employee_code" :current-sort="$sort ?? 'name'" :current-direction="$direction ?? 'asc'">Code</x-ui.sortable-th>
                        <x-ui.sortable-th column="phone" :current-sort="$sort ?? 'name'" :current-direction="$direction ?? 'asc'">Contact No</x-ui.sortable-th>
                        <x-ui.sortable-th column="branch" :current-sort="$sort ?? 'name'" :current-direction="$direction ?? 'asc'">Branch</x-ui.sortable-th>
                        <x-ui.sortable-th column="department" :current-sort="$sort ?? 'name'" :current-direction="$direction ?? 'asc'">Department</x-ui.sortable-th>
                        <x-ui.sortable-th column="designation" :current-sort="$sort ?? 'name'" :current-direction="$direction ?? 'asc'">Designation</x-ui.sortable-th>
                        <x-ui.sortable-th column="joining_date" :current-sort="$sort ?? 'name'" :current-direction="$direction ?? 'asc'" default-direction="desc">Joining Date</x-ui.sortable-th>
                        <x-ui.sortable-th column="direct_reports_count" :current-sort="$sort ?? 'name'" :current-direction="$direction ?? 'asc'" default-direction="desc">Reports</x-ui.sortable-th>
                        <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        @php
                            $photoSrc = $item->photo_path
                                ? route('hrms.employees.photo', $item)
                                : asset('images/4205906.png');
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2">
                                <img
                                    src="{{ $photoSrc }}"
                                    alt="{{ $item->name }}"
                                    class="h-10 w-10 rounded-full border border-slate-200 object-cover bg-slate-50"
                                >
                            </td>
                            <td class="px-3 py-2 font-medium">{{ $item->name }}</td>
                            <td class="px-3 py-2">{{ $item->employee_code ?: '—' }}</td>
                            <td class="px-3 py-2">{{ $item->phone ?: '—' }}</td>
                            <td class="px-3 py-2">{{ $item->branch?->name ?: '—' }}</td>
                            <td class="px-3 py-2">{{ $item->department?->name ?: '—' }}</td>
                            <td class="px-3 py-2">{{ $item->designation?->name ?: '—' }}</td>
                            <td class="px-3 py-2">{{ $item->joining_date?->format('d M Y') ?: '—' }}</td>
                            <td class="px-3 py-2">{{ $item->direct_reports_count }}</td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                <div class="inline-flex flex-nowrap items-center justify-end gap-1">
                                    <x-ui.button variant="secondary" size="sm" href="{{ route('hrms.employees.show', $item) }}">View</x-ui.button>
                                    <x-ui.button variant="secondary" size="sm" href="{{ route('hrms.employees.edit', ['employee' => $item, 'as_manager' => 1]) }}">Edit</x-ui.button>
                                    <form method="POST" action="{{ route('hrms.managers.destroy', $item) }}" class="inline" onsubmit="return confirm('Delete manager {{ $item->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger" size="sm">Delete</x-ui.button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-3 py-6 text-center text-slate-500">No managers found. Click Add Manager to create one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $items->links() }}</div>
    </x-ui.card>
</div>
@endsection
