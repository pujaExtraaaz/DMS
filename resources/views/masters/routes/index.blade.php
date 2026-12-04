@extends('layouts.dms')

@section('title', 'Routes')

@section('content')
<div id="listing-container" data-dynamic-container>
    <x-ui.page-header title="Routes" description="Manage Route master data.">
        <x-slot name="actions">
            <x-ui.button variant="primary" :href="route('masters.routes.create')">+ Add Route</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.table-toolbar
            :search="$search ?? request('search')"
            search-placeholder="Search Route Name, Code..."
            :reset-url="route('masters.routes.index')"
        >
            <x-slot name="filters">
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Area</label>
                    <select
                        name="area_id"
                        data-dynamic-filter
                        class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">All Areas</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" @selected(request('area_id') == $area->id)>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>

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
                        Route Name
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="code" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                        Code
                    </x-ui.sortable-th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold tracking-wider text-gray-500">Area</th>
                    <x-ui.sortable-th column="is_active" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                        Status
                    </x-ui.sortable-th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-semibold tracking-wider text-gray-500">Actions</th>
                </tr>
            </x-slot>
            @forelse ($items as $item)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $item->name }}</td>
                    <td class="px-6 py-4 text-sm font-mono text-gray-600">{{ $item->code ?: '—' }}</td>
                    <td class="px-6 py-4 text-sm text-gray-600">{{ $item->area?->name ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm">
                        <x-ui.badge :variant="$item->is_active ? 'success' : 'default'">{{ $item->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                    </td>
                    <td class="px-6 py-4 text-right text-sm space-x-2">
                        <x-ui.button variant="ghost" size="sm" :href="route('masters.routes.edit', $item)">Edit</x-ui.button>
                        <form method="POST" action="{{ route('masters.routes.destroy', $item) }}" class="inline" onsubmit="return confirm('Delete this record?')">
                            @csrf @method('DELETE')
                            <x-ui.button type="submit" variant="danger" size="sm">Delete</x-ui.button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-0">
                        <x-ui.empty-state
                            title="No matching routes found"
                            description="Try clearing search or filters to see more results."
                            class="border-0 rounded-none py-10"
                        >
                            <x-slot name="action">
                                <a href="{{ route('masters.routes.index') }}" data-reset-filters class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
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