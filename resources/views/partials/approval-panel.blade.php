@php
    use App\Domains\Approval\Models\ApprovalInstance;
    $approvalInstance = $approvalInstance
        ?? ApprovalInstance::query()
            ->with(['events.user', 'events.signature', 'template.stages'])
            ->where('approvable_type', $approvable::class)
            ->where('approvable_id', $approvable->getKey())
            ->latest('id')
            ->first();
@endphp

@if($approvalInstance)
    <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Approval Workflow</h3>
                <p class="text-xs text-slate-500">{{ $approvalInstance->statusLabel() }} · Stage {{ $approvalInstance->current_stage_sequence }}</p>
            </div>
            <a href="{{ route('organization.approvals.show', $approvalInstance) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Open →</a>
        </div>
        <div class="space-y-2">
            @foreach($approvalInstance->events->take(5) as $event)
                <div class="text-xs text-slate-600 border-l-2 border-slate-200 pl-2">
                    <span class="font-semibold">{{ ucfirst($event->action) }}</span>
                    by {{ $event->user?->name ?: 'System' }}
                    <span class="text-slate-400">· {{ $event->acted_at?->format('d M Y H:i') }}</span>
                    @if($event->remarks)
                        <div class="text-slate-500 mt-0.5">{{ \Illuminate\Support\Str::limit($event->remarks, 120) }}</div>
                    @endif
                </div>
            @endforeach
        </div>
        @php
            $sigEvents = $approvalInstance->events->filter(fn ($e) => $e->signature);
        @endphp
        @if($sigEvents->isNotEmpty())
            <div class="pt-2 border-t border-slate-100">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400 mb-2">Signatures</p>
                <div class="flex flex-wrap gap-3">
                    @foreach($sigEvents as $event)
                        <div class="text-center">
                            @if($event->signature->signature_path)
                                <img src="{{ asset('storage/'.$event->signature->signature_path) }}" alt="Sig" class="h-10 object-contain mx-auto border rounded bg-white px-1">
                            @else
                                <div class="h-10 w-20 flex items-center justify-center border rounded bg-slate-50 text-[10px] text-slate-400">Confirmed</div>
                            @endif
                            <p class="text-[10px] text-slate-500 mt-1">{{ $event->user?->name }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endif
