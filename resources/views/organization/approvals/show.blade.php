@extends('layouts.dms')
@section('title', 'Approval #'.$approval->id)
@section('content')
<x-ui.page-header :title="$approval->title ?: ('Approval #'.$approval->id)" :description="'Status: '.$approval->statusLabel()">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('organization.approvals.index')">Back to Inbox</x-ui.button>
    </x-slot>
</x-ui.page-header>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <x-ui.card class="lg:col-span-2">
        <h3 class="text-sm font-semibold text-slate-800 mb-3">History</h3>
        <div class="space-y-3">
            @forelse($approval->events as $event)
                <div class="rounded-xl border border-slate-200 p-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ ucfirst($event->action) }} @if($event->stage_key)<span class="text-slate-500 font-normal">({{ str_replace('_', ' ', $event->stage_key) }})</span>@endif</p>
                            <p class="text-xs text-slate-500">{{ $event->user?->name ?: 'System' }} · {{ $event->acted_at?->format('d M Y H:i') }}</p>
                        </div>
                        @if($event->signature)
                            <span class="text-[11px] rounded-full bg-emerald-50 text-emerald-700 px-2 py-0.5 border border-emerald-100">Signed</span>
                        @endif
                    </div>
                    @if($event->remarks)
                        <p class="mt-2 text-sm text-slate-700">{{ $event->remarks }}</p>
                    @endif
                    @if($event->signature?->signature_path)
                        <img src="{{ asset('storage/'.$event->signature->signature_path) }}" alt="Signature" class="mt-2 h-16 object-contain border border-slate-100 rounded bg-white p-1">
                    @elseif($event->signature)
                        <p class="mt-1 text-[11px] text-slate-400 font-mono">Hash: {{ \Illuminate\Support\Str::limit($event->signature->confirmation_hash, 16) }}</p>
                    @endif
                </div>
            @empty
                <x-ui.empty-state title="No events yet" />
            @endforelse
        </div>
    </x-ui.card>

    <div class="space-y-4">
        <x-ui.card>
            <h3 class="text-sm font-semibold text-slate-800 mb-2">Details</h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Form</dt><dd>{{ str_replace('_', ' ', ucfirst($approval->form_type)) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Stage</dt><dd>{{ $approval->current_stage_sequence }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Pending</dt><dd>{{ $approval->pendingApprover?->name ?: ($approval->pending_approver_role ?: '—') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Submitted</dt><dd>{{ $approval->submitted_at?->format('d M Y H:i') ?: '—' }}</dd></div>
            </dl>
        </x-ui.card>

        @if(! $approval->isFinalized())
            <x-ui.card>
                <h3 class="text-sm font-semibold text-slate-800 mb-3">Decide</h3>
                <form method="POST" action="{{ route('organization.approvals.decide', $approval) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Action</label>
                        <select name="action" class="block w-full rounded-lg border-gray-300 text-sm" required>
                            <option value="approve">Approve / Advance</option>
                            <option value="return">Return for correction</option>
                            <option value="reject">Reject</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Remarks</label>
                        <textarea name="remarks" rows="3" class="block w-full rounded-lg border-gray-300 text-sm" placeholder="Required for reject/return">{{ old('remarks') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Signature image (optional)</label>
                        <input type="file" name="signature" accept="image/*" class="block w-full text-sm">
                    </div>
                    <x-ui.button variant="primary" type="submit" class="w-full">Submit Decision</x-ui.button>
                </form>
            </x-ui.card>
        @endif
    </div>
</div>
@endsection
