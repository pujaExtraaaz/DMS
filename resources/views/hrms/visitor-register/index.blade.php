@extends('layouts.dms')
@section('title', 'Visitor Register')
@section('content')
<x-ui.page-header title="Visitor Register" description="Office visitor entry and exit register">
    <x-slot name="actions">
        @if($canCreate)
            <a href="{{ route('hrms.visitor-register.create', $filters) }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">+ Add Visitor</a>
        @endif
    </x-slot>
</x-ui.page-header>

@if(session('success'))
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
@endif

<form method="GET" action="{{ route('hrms.visitor-register.index') }}" class="mb-5 flex flex-wrap items-center gap-2">
    <div class="relative">
        <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search visitor no, name, mobile..."
               class="w-64 rounded-full border-slate-300 py-2 pl-4 pr-4 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    </div>
    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="rounded-lg border-slate-300 text-sm" title="From Date">
    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="rounded-lg border-slate-300 text-sm" title="To Date">
    <input type="time" name="time_in" value="{{ $filters['time_in'] ?? '' }}" class="rounded-lg border-slate-300 text-sm" title="Time In from">
    <input type="time" name="time_out" value="{{ $filters['time_out'] ?? '' }}" class="rounded-lg border-slate-300 text-sm" title="Time Out to">
    <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white">Apply</button>
    <a href="{{ route('hrms.visitor-register.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700">Reset Filters</a>
</form>

<x-ui.card>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">S.No.</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Visitor No.</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Visitor Name</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Mobile</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Date</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Time In</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Time Out</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Reason</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Person to Meet</th>
                    <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($visitors as $i => $v)
                    <tr>
                        <td class="px-3 py-2">{{ $visitors->firstItem() + $i }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $v->visitor_number }}</td>
                        <td class="px-3 py-2 font-medium">{{ $v->visitor_name }}</td>
                        <td class="px-3 py-2">{{ $v->mobile }}</td>
                        <td class="px-3 py-2">{{ $v->visit_date?->format('d M Y') }}</td>
                        <td class="px-3 py-2">{{ substr((string) $v->time_in, 0, 5) }}</td>
                        <td class="px-3 py-2">{{ $v->time_out ? substr((string) $v->time_out, 0, 5) : '—' }}</td>
                        <td class="px-3 py-2">{{ $v->reason }}</td>
                        <td class="px-3 py-2">{{ $v->person_to_meet ?: '—' }}</td>
                        <td class="px-3 py-2 text-right space-x-2">
                            <a href="{{ route('hrms.visitor-register.show', array_merge(['visitor_register' => $v], $filters)) }}" class="text-indigo-600 text-xs font-semibold hover:underline">View</a>
                            @if($canEdit)
                                <a href="{{ route('hrms.visitor-register.edit', array_merge(['visitor_register' => $v], $filters)) }}" class="text-slate-600 text-xs font-semibold hover:underline">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-3 py-8 text-center text-slate-500">No visitors found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $visitors->links() }}</div>
</x-ui.card>
@endsection
