@extends('layouts.dms')
@section('title', 'Serial Lifecycle')
@section('content')
<x-ui.page-header title="Serial Lifecycle" description="Lookup, reserve, deliver, and return tracked serials" />

<x-ui.card class="mb-6">
<form method="GET" class="flex flex-col md:flex-row gap-3 md:items-end">
<div class="flex-1"><x-ui.input name="serial_number" label="Serial Number" :value="$query" /></div>
<x-ui.button type="submit" variant="primary">Lookup</x-ui.button>
</form>
</x-ui.card>

@if($query !== '')
    @if($serial)
        <x-ui.card class="mb-6" title="Serial Detail">
            @include('inventory.serials.partials.warranty-result', ['serial' => $serial])
            <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-slate-100 pt-4 text-sm">
                <div><p class="text-xs text-slate-500">Stock Status</p><p class="font-semibold">{{ ucfirst(str_replace('_', ' ', $serial->status)) }}</p></div>
                <div><p class="text-xs text-slate-500">Warehouse</p><p class="font-semibold">{{ $serial->warehouse?->name ?? 'Unassigned' }}</p></div>
                <div><p class="text-xs text-slate-500">Inward</p><p class="font-semibold">{{ $serial->inwardItem?->inward?->inward_no ?? '—' }}</p></div>
                <div><p class="text-xs text-slate-500">Reservation</p><p class="font-semibold">{{ $serial->reservation_note ?? '—' }}</p></div>
                <div><p class="text-xs text-slate-500">Delivered</p><p class="font-semibold">{{ $serial->delivered_at?->format('d M Y H:i') ?? '—' }}</p></div>
                <div><p class="text-xs text-slate-500">Returned</p><p class="font-semibold">{{ $serial->returned_at?->format('d M Y H:i') ?? '—' }}</p></div>
            </div>
        </x-ui.card>
    @else
        <x-ui.empty-state title="Serial not found" description="No product serial matches this number." class="mb-6" />
    @endif
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <x-ui.card title="Reserve">
        <form method="POST" action="{{ route('inventory.serials.reserve') }}" class="space-y-3">@csrf
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Serial numbers</label>
                <textarea name="serial_numbers" rows="3" required class="block w-full rounded-lg border-gray-300 text-sm" placeholder="One Per Line Or Comma-Separated">{{ $serial?->serial_number }}</textarea>
            </div>
            <x-ui.input name="owner_label" label="Reservation note" :value="old('owner_label', 'Sales hold')" required />
            <x-ui.button type="submit" variant="primary">Reserve</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card title="Deliver / Sell">
        <form method="POST" action="{{ route('inventory.serials.deliver') }}" class="space-y-3">@csrf
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Serial numbers</label>
                <textarea name="serial_numbers" rows="3" required class="block w-full rounded-lg border-gray-300 text-sm" placeholder="One Per Line Or Comma-Separated">{{ $serial?->serial_number }}</textarea>
            </div>
            <x-ui.button type="submit" variant="primary">Mark Delivered</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card title="Return to Stock">
        <form method="POST" action="{{ route('inventory.serials.return') }}" class="space-y-3">@csrf
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Serial numbers</label>
                <textarea name="serial_numbers" rows="3" required class="block w-full rounded-lg border-gray-300 text-sm" placeholder="One Per Line Or Comma-Separated">{{ $serial?->serial_number }}</textarea>
            </div>
            <x-ui.select name="warehouse_id" label="Return warehouse" placeholder="Keep Current">
                <option value=""></option>
                @foreach($warehouses as $w)
                    <option value="{{ $w->id }}">{{ $w->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.button type="submit" variant="secondary">Return</x-ui.button>
        </form>
    </x-ui.card>
</div>

<div id="listing-container" data-dynamic-container>
<x-ui.card title="Recent Serials">
<x-ui.table-toolbar
    placeholder="Search Serials By Number, Product, Note..."
    :searchValue="request('search')"
    :resetUrl="route('inventory.serials.index')"
>
    <x-slot name="filters">
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
            <select name="status" data-dynamic-filter data-no-search class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                <option value="">All Statuses</option>
                @foreach(['in_stock', 'reserved', 'delivered', 'returned'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Warehouse</label>
            <select name="warehouse_id" data-dynamic-filter class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                <option value="">All Warehouses</option>
                @foreach($warehouses as $w)
                    <option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }}</option>
                @endforeach
            </select>
        </div>
    </x-slot>
</x-ui.table-toolbar>

<div class="overflow-x-auto">
<table class="min-w-full divide-y divide-slate-200 text-sm">
<thead class="bg-slate-50"><tr>
<x-ui.sortable-th column="serial_number" label="Serial" :currentSort="$sort" :currentDirection="$direction" />
<x-ui.sortable-th column="product" label="Product" :currentSort="$sort" :currentDirection="$direction" />
<x-ui.sortable-th column="status" label="Status" :currentSort="$sort" :currentDirection="$direction" />
<th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Warranty Status</th>
<x-ui.sortable-th column="warehouse" label="Warehouse" :currentSort="$sort" :currentDirection="$direction" />
<th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Note</th>
</tr></thead>
<tbody class="divide-y divide-slate-100">
@forelse($recent as $row)
<tr>
<td class="px-3 py-2"><a class="text-indigo-600 hover:underline" href="{{ route('inventory.serials.index', ['serial_number' => $row->serial_number]) }}">{{ $row->serial_number }}</a></td>
<td class="px-3 py-2 font-medium">{{ $row->product?->name }}</td>
<td class="px-3 py-2">
    <x-ui.badge>{{ ucfirst(str_replace('_', ' ', $row->status)) }}</x-ui.badge>
</td>
<td class="px-3 py-2">
    @php $warrantyStatus = $row->warrantyStatus(); @endphp
    <x-ui.badge :variant="match ($warrantyStatus) { 'Under Warranty' => 'success', 'Out of Warranty' => 'danger', default => 'neutral' }">{{ $warrantyStatus ?? 'No warranty' }}</x-ui.badge>
</td>
<td class="px-3 py-2">{{ $row->warehouse?->name ?? '—' }}</td>
<td class="px-3 py-2">{{ $row->reservation_note ?? '—' }}</td>
</tr>
@empty
<tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">No serials found.</td></tr>
@endforelse
</tbody></table>
</div>
<div class="mt-4">{{ $recent->links() }}</div>
</x-ui.card>
</div>
@endsection
