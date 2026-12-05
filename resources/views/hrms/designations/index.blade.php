@extends('layouts.dms')
@section('title', 'Designations')
@section('content')
<x-ui.page-header title="Designations"><x-slot name="actions"><x-ui.button variant="primary" :href="route('hrms.designations.create')">Add</x-ui.button></x-slot></x-ui.page-header>
<div id="listing-container" data-dynamic-container>
    <x-ui.card>
        <x-ui.table-toolbar
            placeholder="Search Designations By Name, Code..."
            :searchValue="request('search')"
            :resetUrl="route('hrms.designations.index')"
        />

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <x-ui.sortable-th column="name" :current-sort="$sort" :current-direction="$direction">Name</x-ui.sortable-th>
                        <x-ui.sortable-th column="code" :current-sort="$sort" :current-direction="$direction">Code</x-ui.sortable-th>
                        <x-ui.sortable-th column="company" :current-sort="$sort" :current-direction="$direction">Company</x-ui.sortable-th>
                        <x-ui.sortable-th column="department" :current-sort="$sort" :current-direction="$direction">Department</x-ui.sortable-th>
                        <x-ui.sortable-th column="employees_count" :current-sort="$sort" :current-direction="$direction">Employees</x-ui.sortable-th>
                        <x-ui.sortable-th column="is_active" :current-sort="$sort" :current-direction="$direction">Status</x-ui.sortable-th>
                        <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2 font-medium text-slate-900">{{ $item->name }}</td>
                            <td class="px-3 py-2 font-mono text-xs text-slate-600">{{ $item->code }}</td>
                            <td class="px-3 py-2 text-slate-600">{{ $item->company?->name ?? '—' }}</td>
                            <td class="px-3 py-2 text-slate-600">{{ $item->department?->name ?? '—' }}</td>
                            <td class="px-3 py-2 font-semibold text-slate-800">{{ $item->employees_count }}</td>
                            <td class="px-3 py-2">
                                <x-ui.badge :variant="$item->is_active ? 'success' : 'secondary'">{{ $item->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                            </td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                <div class="inline-flex flex-nowrap items-center justify-end gap-1">
                                    <x-ui.button variant="secondary" size="sm" :href="route('hrms.designations.edit', $item)">Edit</x-ui.button>
                                    <form method="POST" action="{{ route('hrms.designations.destroy', $item) }}" class="inline" onsubmit="return confirm('Delete designation {{ addslashes($item->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger" size="sm">Delete</x-ui.button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-6 text-center text-slate-500">No designations found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $items->links() }}</div>
    </x-ui.card>
</div>
@endsection
