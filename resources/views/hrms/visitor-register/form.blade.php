@extends('layouts.dms')
@section('title', $item->exists ? 'Edit Visitor' : 'Add Visitor')
@section('content')
@php $backUrl = route('hrms.visitor-register.index', $returnQuery ?? []); @endphp
<x-ui.page-header :title="$item->exists ? 'Edit Visitor' : 'Add Visitor'">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="$backUrl">Back</x-ui.button>
    </x-slot>
</x-ui.page-header>

@if($errors->any())
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<x-ui.card>
    <form method="POST" action="{{ $item->exists ? route('hrms.visitor-register.update', $item) : route('hrms.visitor-register.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @csrf
        @if($item->exists) @method('PUT') @endif
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Visitor Number</label>
            <input type="text" name="visitor_number" value="{{ old('visitor_number', $item->visitor_number) }}" class="w-full rounded-lg border-slate-300 text-sm bg-slate-50" readonly>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Visitor Name *</label>
            <input type="text" name="visitor_name" value="{{ old('visitor_name', $item->visitor_name) }}" required class="w-full rounded-lg border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Mobile Number *</label>
            <input type="text" name="mobile" value="{{ old('mobile', $item->mobile) }}" required class="w-full rounded-lg border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Date *</label>
            <input type="date" name="visit_date" value="{{ old('visit_date', optional($item->visit_date)->format('Y-m-d') ?? now()->toDateString()) }}" required class="w-full rounded-lg border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Time In *</label>
            <input type="time" name="time_in" value="{{ old('time_in', $item->time_in ? substr((string)$item->time_in,0,5) : now()->format('H:i')) }}" required class="w-full rounded-lg border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Time Out</label>
            <input type="time" name="time_out" value="{{ old('time_out', $item->time_out ? substr((string)$item->time_out,0,5) : '') }}" class="w-full rounded-lg border-slate-300 text-sm">
        </div>
        <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-600 mb-1">Reason for Visit *</label>
            <input type="text" name="reason" value="{{ old('reason', $item->reason) }}" required class="w-full rounded-lg border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Person to Meet</label>
            <input type="text" name="person_to_meet" value="{{ old('person_to_meet', $item->person_to_meet) }}" class="w-full rounded-lg border-slate-300 text-sm">
        </div>
        <div class="sm:col-span-2 lg:col-span-3">
            <label class="block text-xs font-semibold text-slate-600 mb-1">Remarks</label>
            <textarea name="remarks" rows="3" class="w-full rounded-lg border-slate-300 text-sm">{{ old('remarks', $item->remarks) }}</textarea>
        </div>
        <div class="sm:col-span-2 lg:col-span-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Save</button>
        </div>
    </form>
</x-ui.card>
@endsection
