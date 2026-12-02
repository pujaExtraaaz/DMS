@extends('layouts.dms')
@section('title', 'Delivery Challans')
@section('content')
<x-ui.page-header title="Delivery Challans">
    <x-slot name="actions">
        <x-ui.button variant="primary" :href="route('delivery-challans.create')">New Challan</x-ui.button>
    </x-slot>
</x-ui.page-header>
<div id="listing-container" data-dynamic-container>
    <x-ui.card>
        <x-ui.table-toolbar
            placeholder="Search Challans By Number, Vehicle, LR..."
            :searchValue="request('search')"
            :resetUrl="route('delivery-challans.index')"
        >
            <x-slot name="filters">
                <select name="status" class="rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500" data-dynamic-filter>
                    <option value="">All statuses</option>
                    @foreach(['draft', 'dispatched', 'delivered', 'partially_returned', 'returned', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected(request('status')===$status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                    @endforeach
                </select>
                <select name="challan_type" class="rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500" data-dynamic-filter>
                    <option value="">All types</option>
                    @foreach(($challanTypes ?? \App\Domains\Sales\Models\ChallanType::optionsForSelect()) as $type)
                        <option value="{{ $type['code'] }}" @selected(request('challan_type')===$type['code'])>{{ $type['name'] }}</option>
                    @endforeach
                </select>
                <select name="customer_id" class="rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500" data-dynamic-filter>
                    <option value="">All Customers</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" @selected(request('customer_id')==$c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </x-slot>
        </x-ui.table-toolbar>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50"><tr>
                    <x-ui.sortable-th column="challan_no" label="Challan" :currentSort="$sort" :currentDirection="$direction" />
                    <x-ui.sortable-th column="customer" label="Party" :currentSort="$sort" :currentDirection="$direction" />
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Type</th>
                    <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Issued / Returned / Out</th>
                    <x-ui.sortable-th column="status" label="Status" :currentSort="$sort" :currentDirection="$direction" />
                    <x-ui.sortable-th column="challan_date" label="Date" :currentSort="$sort" :currentDirection="$direction" />
                    <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Actions</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2 font-medium font-mono text-xs">{{ $item->challan_no }}</td>
                            <td class="px-3 py-2">{{ $item->customer?->name ?: $item->supplier?->name }}</td>
                            <td class="px-3 py-2 text-xs text-slate-600">{{ str_replace('_', ' ', ucfirst($item->challan_type ?? 'other')) }}</td>
                            <td class="px-3 py-2 text-right text-xs font-mono">
                                {{ $item->items->sum('quantity') }}
                                / {{ $item->items->sum('qty_returned') }}
                                / {{ max(0, $item->items->sum('quantity') - $item->items->sum('qty_returned')) }}
                            </td>
                            <td class="px-3 py-2"><x-ui.badge variant="info">{{ $item->status_label ?? ucfirst($item->status) }}</x-ui.badge></td>
                            <td class="px-3 py-2 text-slate-600 text-sm">{{ $item->challan_date?->format('d M Y') ?? '—' }}</td>
                            <td class="px-3 py-2 text-right"><x-ui.button variant="secondary" size="sm" :href="route('delivery-challans.show', $item)">View</x-ui.button></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-6 text-center text-slate-500">No delivery challans found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $items->links() }}</div>
    </x-ui.card>
</div>
@endsection
