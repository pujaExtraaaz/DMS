@extends('layouts.dms')
@section('title', 'Visitor '.$item->visitor_number)
@section('content')
@php $backUrl = route('hrms.visitor-register.index', $returnQuery ?? []); @endphp
<x-ui.page-header :title="'Visitor '.$item->visitor_number">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="$backUrl">Back</x-ui.button>
        @if($canEdit)
            <a href="{{ route('hrms.visitor-register.edit', array_merge(['visitor_register' => $item], $returnQuery ?? [])) }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white">Edit</a>
        @endif
    </x-slot>
</x-ui.page-header>

<x-ui.card>
    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
        <div><dt class="text-xs text-slate-500">Visitor Number</dt><dd class="font-mono font-semibold">{{ $item->visitor_number }}</dd></div>
        <div><dt class="text-xs text-slate-500">Visitor Name</dt><dd class="font-semibold">{{ $item->visitor_name }}</dd></div>
        <div><dt class="text-xs text-slate-500">Mobile</dt><dd>{{ $item->mobile }}</dd></div>
        <div><dt class="text-xs text-slate-500">Date</dt><dd>{{ $item->visit_date?->format('d M Y') }}</dd></div>
        <div><dt class="text-xs text-slate-500">Time In</dt><dd>{{ substr((string)$item->time_in, 0, 5) }}</dd></div>
        <div><dt class="text-xs text-slate-500">Time Out</dt><dd>{{ $item->time_out ? substr((string)$item->time_out, 0, 5) : '—' }}</dd></div>
        <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Reason</dt><dd>{{ $item->reason }}</dd></div>
        <div><dt class="text-xs text-slate-500">Person to Meet</dt><dd>{{ $item->person_to_meet ?: '—' }}</dd></div>
        <div class="sm:col-span-2 lg:col-span-3"><dt class="text-xs text-slate-500">Remarks</dt><dd>{{ $item->remarks ?: '—' }}</dd></div>
        <div><dt class="text-xs text-slate-500">Created By</dt><dd>{{ $item->creator?->name ?: '—' }}</dd></div>
        <div><dt class="text-xs text-slate-500">Updated By</dt><dd>{{ $item->updater?->name ?: '—' }}</dd></div>
    </dl>
    @if($canDelete)
        <form method="POST" action="{{ route('hrms.visitor-register.destroy', $item) }}" class="mt-6" onsubmit="return confirm('Archive this visitor record?')">
            @csrf
            @method('DELETE')
            @foreach(($returnQuery ?? []) as $key => $val)
                @if(filled($val))<input type="hidden" name="{{ $key }}" value="{{ $val }}">@endif
            @endforeach
            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">Delete</button>
        </form>
    @endif
</x-ui.card>
@endsection
