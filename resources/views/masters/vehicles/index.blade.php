@extends('layouts.dms')

@section('title', 'Vehicles')

@section('content')
<div id="listing-container" data-dynamic-container>
    <x-ui.page-header title="Vehicles" description="Manage Vehicle master data.">
        <x-slot name="actions">
            <x-ui.button variant="primary" :href="route('masters.vehicles.create')">+ Add Vehicle</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.table-toolbar
            :search="$search ?? request('search')"
            search-placeholder="Search Vehicle Name, Reg No, Type..."
            :reset-url="route('masters.vehicles.index')"
        >
            <x-slot name="filters">
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
                    <select
                        name="status"
                        data-dynamic-filter
                        data-no-search
                        class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
            </x-slot>
        </x-ui.table-toolbar>

        <x-ui.table>
            <x-slot name="head">
                <tr>
                    <x-ui.sortable-th column="name" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                        Vehicle Name
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="registration_no" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                        Registration No
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="type" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                        Type
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="is_active" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                        Status
                    </x-ui.sortable-th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-semibold tracking-wider text-gray-500">Actions</th>
                </tr>
            </x-slot>
            @forelse ($items as $item)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $item->name }}</td>
                    <td class="px-6 py-4 text-sm font-mono text-gray-600">{{ $item->registration_no ?: '—' }}</td>
                    <td class="px-6 py-4 text-sm text-gray-600">{{ $item->type ?: '—' }}</td>
                    <td class="px-6 py-4 text-sm">
                        <x-ui.badge :variant="$item->is_active ? 'success' : 'default'">{{ $item->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                    </td>
                    <td class="px-6 py-4 text-right text-sm space-x-2">
                        <x-ui.button variant="ghost" size="sm" :href="route('masters.vehicles.edit', $item)">Edit</x-ui.button>
                        <form method="POST" action="{{ route('masters.vehicles.destroy', $item) }}" class="inline" onsubmit="return confirm('Delete this record?')">
                            @csrf @method('DELETE')
                            <x-ui.button type="submit" variant="danger" size="sm">Delete</x-ui.button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-0">
                        <x-ui.empty-state
                            title="No matching vehicles found"
                            description="Try clearing search or filters to see more results."
                            class="border-0 rounded-none py-10"
                        >
                            <x-slot name="action">
                                <a href="{{ route('masters.vehicles.index') }}" data-reset-filters class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                                    Reset Filters
                                </a>
                            </x-slot>
                        </x-ui.empty-state>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
        <div class="mt-4">{{ $items->links() }}</div>
    </x-ui.card>
</div>
@endsection