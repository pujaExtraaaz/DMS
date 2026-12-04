@extends('layouts.dms')
@section('title', 'Bulk Import')
@section('content')

<x-ui.page-header title="Bulk Import" description="Download templates and import masters, catalog, parties, and transactions." />

@if(session('status'))
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between">
        <div>{{ session('status') }}</div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-xs font-semibold">&times;</button>
    </div>
@endif

@if(session('error'))
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex items-center justify-between">
        <div>{{ session('error') }}</div>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900 text-xs font-semibold">&times;</button>
    </div>
@endif

@if($summary)
    <x-ui.card class="mb-6 border-slate-300 shadow-sm" title="Last import result — {{ ucfirst(str_replace('-', ' ', $summary['type'])) }}">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs text-slate-500 font-medium">Batch summary metrics</span>
            <form action="{{ route('masters.bulk-import.clear-summary') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="text-xs text-slate-500 hover:text-slate-800 underline">Dismiss summary</button>
            </form>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4 text-sm">
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2.5">
                <span class="text-xs font-medium uppercase tracking-wider text-emerald-700">Created</span>
                <div class="text-xl font-bold text-emerald-800">{{ $summary['created'] }}</div>
                <span class="text-[11px] text-emerald-600">New records added</span>
            </div>
            <div class="rounded-lg bg-indigo-50 border border-indigo-200 px-3 py-2.5">
                <span class="text-xs font-medium uppercase tracking-wider text-indigo-700">Updated</span>
                <div class="text-xl font-bold text-indigo-800">{{ $summary['updated'] }}</div>
                <span class="text-[11px] text-indigo-600">Existing records modified</span>
            </div>
            <div class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2.5">
                <span class="text-xs font-medium uppercase tracking-wider text-amber-700">Skipped</span>
                <div class="text-xl font-bold text-amber-800">{{ $summary['skipped'] }}</div>
                <span class="text-[11px] text-amber-600">Unchanged records</span>
            </div>
            <div class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2.5">
                <span class="text-xs font-medium uppercase tracking-wider text-rose-700">Failed</span>
                <div class="text-xl font-bold text-rose-800">{{ $summary['failed'] ?? count($summary['errors']) }}</div>
                <span class="text-[11px] text-rose-600">Errors encountered</span>
            </div>
        </div>

        @if(! empty($summary['missing_uoms']))
            <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50/70 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-200 pb-3 mb-3">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-amber-200 text-amber-800 font-bold text-xs">!</span>
                        <h4 class="text-sm font-semibold text-amber-900">Unresolved UOM Values Detected</h4>
                        <span class="rounded bg-amber-200 px-2 py-0.5 text-xs font-semibold text-amber-800">
                            {{ count($summary['missing_uoms']) }} missing UOM{{ count($summary['missing_uoms']) > 1 ? 's' : '' }}
                        </span>
                    </div>
                    @if(! empty($summary['pending_file']))
                        <form action="{{ route('masters.bulk-import.retry') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-700">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                Retry Import Now
                            </button>
                        </form>
                    @endif
                </div>

                <p class="text-xs text-amber-800 mb-3">
                    The imported rows below contain UOM values that could not be matched automatically. Map them to an existing UOM in your master, or add them as new units. Once mapped or created, click <strong>Retry Import Now</strong> to import the failed rows.
                </p>

                <div class="space-y-3">
                    @foreach($summary['missing_uoms'] as $rawUom => $m)
                        <div class="rounded-lg border border-amber-200 bg-white p-3 shadow-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2 pb-2 border-b border-slate-100">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-slate-500">Imported Value:</span>
                                    <span class="inline-block rounded bg-rose-100 font-mono text-xs font-bold text-rose-800 px-2 py-0.5">
                                        "{{ $m['imported_uom'] }}"
                                    </span>
                                    <span class="text-xs text-slate-500">
                                        ({{ $m['count'] }} product{{ $m['count'] > 1 ? 's' : '' }} affected)
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    Sample rows: {{ implode(', ', $m['sample_rows'] ?? []) }}
                                </div>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 text-xs">
                                <!-- Option 1: Map to existing UOM -->
                                <div class="rounded border border-slate-200 bg-slate-50/70 p-2.5">
                                    <div class="font-semibold text-slate-700 mb-1.5 flex items-center gap-1">
                                        <span>Option A: Map to Existing UOM</span>
                                    </div>
                                    <form action="{{ route('masters.bulk-import.map-uom') }}" method="POST" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="imported_uom" value="{{ $m['imported_uom'] }}">
                                        <select name="uom_id" required class="flex-1 rounded border-slate-300 text-xs py-1 px-2 focus:ring-indigo-500 focus:border-indigo-500">
                                            <option value="">-- Choose target UOM --</option>
                                            @foreach($allUoms as $uom)
                                                <option value="{{ $uom->id }}">{{ $uom->name }} ({{ $uom->code }})</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="rounded bg-indigo-600 px-2.5 py-1 font-semibold text-white hover:bg-indigo-700">
                                            Save Mapping
                                        </button>
                                    </form>
                                </div>

                                <!-- Option 2: Add to UOM Master -->
                                <div class="rounded border border-slate-200 bg-slate-50/70 p-2.5">
                                    <div class="font-semibold text-slate-700 mb-1.5 flex items-center gap-1">
                                        <span>Option B: Add to UOM Master</span>
                                    </div>
                                    <form action="{{ route('masters.bulk-import.add-uom') }}" method="POST" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="imported_uom" value="{{ $m['imported_uom'] }}">
                                        <input type="text" name="name" value="{{ $m['suggested_name'] ?? '' }}" placeholder="Name (e.g. Job)" required class="w-32 rounded border-slate-300 text-xs py-1 px-2">
                                        <input type="text" name="code" value="{{ $m['suggested_code'] ?? '' }}" placeholder="Code (e.g. JOB)" required class="w-24 uppercase rounded border-slate-300 text-xs py-1 px-2">
                                        <button type="submit" class="rounded bg-emerald-600 px-2.5 py-1 font-semibold text-white hover:bg-emerald-700">
                                            Create in Master
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(! empty($summary['errors']))
            <div class="mt-4">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-700">Failure Details</h4>
                    <div class="flex items-center gap-2">
                        @if(! empty($summary['pending_file']))
                            <form action="{{ route('masters.bulk-import.retry') }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                    🔄 Retry Failed Import
                                </button>
                            </form>
                        @endif
                        @if(! empty($summary['errors_file']))
                            <a href="{{ route('masters.bulk-import.errors', ['filename' => basename($summary['errors_file'])]) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                Download Error CSV
                            </a>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto max-h-72 border rounded-lg bg-white">
                    <table class="min-w-full text-xs">
                        <thead class="bg-slate-100 sticky top-0 text-slate-700">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">Row Number</th>
                                <th class="px-3 py-2 text-left font-semibold">Product Identifier</th>
                                <th class="px-3 py-2 text-left font-semibold">Imported UOM</th>
                                <th class="px-3 py-2 text-left font-semibold">Field</th>
                                <th class="px-3 py-2 text-left font-semibold">Reason for Failure</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($summary['errors'] as $err)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-3 py-2 font-mono text-slate-700">{{ $err['row'] ?? '-' }}</td>
                                    <td class="px-3 py-2 font-medium text-slate-800">{{ $err['product_identifier'] ?? 'N/A' }}</td>
                                    <td class="px-3 py-2 font-mono text-slate-600">
                                        @if(! empty($err['imported_uom']) && $err['imported_uom'] !== 'N/A')
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-700">{{ $err['imported_uom'] }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 font-mono text-slate-500">{{ $err['field'] ?? '-' }}</td>
                                    <td class="px-3 py-2 text-rose-700">{{ $err['message'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </x-ui.card>
@endif

@if($uomMappings->isNotEmpty())
    <div x-data="{ open: false }" class="mb-6 rounded-xl border border-slate-200 bg-white shadow-xs">
        <button type="button" @click="open = !open" class="flex w-full items-center justify-between p-4 text-left">
            <div class="flex items-center gap-2">
                <span class="text-sm font-semibold text-slate-800">Saved UOM Mappings ({{ $uomMappings->count() }})</span>
                <span class="rounded bg-indigo-100 px-2 py-0.5 text-xs text-indigo-700">Auto-resolved during bulk import</span>
            </div>
            <span class="text-xs font-semibold text-indigo-600" x-text="open ? 'Hide' : 'Show'">Show</span>
        </button>
        <div x-show="open" class="border-t border-slate-100 p-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2 text-xs">
                @foreach($uomMappings as $mapping)
                    <div class="flex items-center justify-between rounded border border-slate-200 bg-slate-50 px-3 py-2">
                        <div>
                            <span class="font-mono font-bold text-slate-700">"{{ $mapping->imported_uom }}"</span>
                            <span class="text-slate-400 mx-1">&rarr;</span>
                            <span class="font-semibold text-indigo-700">{{ $mapping->uom?->name }} ({{ $mapping->uom?->code }})</span>
                        </div>
                        <form action="{{ route('masters.bulk-import.delete-uom-mapping', $mapping) }}" method="POST" onsubmit="return confirm('Remove this UOM mapping?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:text-rose-800 font-bold px-1">&times;</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif

@php
    $defaultGroup = array_key_first($importGroups);
    if (! empty($summary['type'])) {
        foreach ($importGroups as $groupKey => $group) {
            if (in_array($summary['type'], $group['types'], true)) {
                $defaultGroup = $groupKey;
                break;
            }
        }
    }
@endphp

<p class="mb-4 text-xs text-slate-500">
    Recommended order: Setup → Masters → Purchases → Inventory → HR · CRM.
    Templates are CSV with a header row plus one sample row. Column names are case-insensitive.
</p>

<div
    class="space-y-4"
    x-data="{ activeGroup: @js($defaultGroup) }"
>
    <nav
        class="sticky top-2 z-20 overflow-x-auto rounded-xl border border-slate-200/80 bg-white/95 p-2 shadow-sm backdrop-blur supports-[backdrop-filter]:bg-white/85"
        aria-label="Bulk import modules"
    >
        <div class="flex min-w-max items-center gap-1.5">
            @foreach($importGroups as $groupKey => $group)
                <button
                    type="button"
                    @click="activeGroup = '{{ $groupKey }}'"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition whitespace-nowrap"
                    :class="activeGroup === '{{ $groupKey }}'
                        ? 'bg-indigo-600 text-white shadow-sm'
                        : 'bg-slate-50 text-slate-700 ring-1 ring-slate-200 hover:bg-slate-100 hover:text-slate-900'"
                >
                    <span>{{ $group['label'] }}</span>
                    <span
                        class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                        :class="activeGroup === '{{ $groupKey }}' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600'"
                    >{{ count($group['types']) }}</span>
                </button>
            @endforeach
        </div>
    </nav>

    @foreach($importGroups as $groupKey => $group)
        <div x-show="activeGroup === '{{ $groupKey }}'" x-cloak class="space-y-3">
            <div class="flex items-baseline justify-between gap-2">
                <h2 class="text-sm font-semibold text-slate-800">{{ $group['label'] }}</h2>
                <p class="text-[11px] text-slate-500">{{ count($group['types']) }} import{{ count($group['types']) === 1 ? '' : 's' }}</p>
            </div>

            @if(empty($group['types']))
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center">
                    <p class="text-sm font-medium text-slate-700">No {{ $group['label'] }} imports yet</p>
                    <p class="mt-1 text-xs text-slate-500">Stock and inventory transaction imports will appear here when available.</p>
                </div>
            @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($group['types'] as $type)
                    @php $definition = $importTypes[$type] ?? null; @endphp
                    @continue(! $definition)
                    <x-ui.card :title="$definition['label']">
                        <p class="text-xs text-slate-500 mb-3">{!! $definition['note'] !!}</p>

                        <div class="mb-3 space-y-2 rounded-lg border border-slate-200 bg-slate-50/80 p-2.5 text-[11px] text-slate-700">
                            <div>
                                <span class="font-semibold uppercase tracking-wide text-slate-500">Required</span>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @foreach($definition['required'] as $column)
                                        <code class="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-[10px] text-rose-800">{{ $column }}</code>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <span class="font-semibold uppercase tracking-wide text-slate-500">Match key</span>
                                <p class="mt-0.5 text-slate-600">{{ $definition['match'] }}</p>
                            </div>
                            <details class="group">
                                <summary class="cursor-pointer select-none font-semibold uppercase tracking-wide text-indigo-600 hover:text-indigo-800">
                                    Template columns ({{ count($definition['columns']) }})
                                </summary>
                                <div class="mt-1.5 flex flex-wrap gap-1">
                                    @foreach($definition['columns'] as $column)
                                        <code class="rounded bg-white px-1.5 py-0.5 font-mono text-[10px] text-slate-700 ring-1 ring-slate-200">{{ $column }}</code>
                                    @endforeach
                                </div>
                            </details>
                        </div>

                        <div class="flex flex-col gap-2">
                            <a href="{{ route('masters.bulk-import.template', $type) }}"
                               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Download template CSV
                            </a>
                            <form method="POST" enctype="multipart/form-data" action="{{ route('masters.bulk-import.upload', $type) }}" class="space-y-2" @if($type === 'products') data-live-import data-progress-url="{{ route('masters.bulk-import.progress', ['id' => 'PROGRESS']) }}" data-cancel-url="{{ route('masters.bulk-import.cancel', ['id' => 'PROGRESS']) }}" @endif>
                                @csrf
                                <input type="file" name="file" required accept=".csv,.xlsx,.xls" class="block w-full text-xs">
                                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                                    Upload &amp; import
                                </button>
                            </form>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
            @endif
        </div>
    @endforeach
</div>

<div id="import-progress" class="fixed inset-0 z-[80] hidden items-center justify-center bg-slate-900/50 p-4" aria-hidden="true">
    <div class="w-full max-w-sm rounded-2xl bg-white px-6 py-6 text-center shadow-xl">
        <div id="import-ring" class="mx-auto grid h-28 w-28 place-items-center rounded-full" style="background: conic-gradient(#4f46e5 0%, #e2e8f0 0%);">
            <div class="grid h-20 w-20 place-items-center rounded-full bg-white">
                <span id="import-percent" class="text-xl font-semibold text-slate-800">0%</span>
            </div>
        </div>
        <p id="import-status" class="mt-4 text-sm font-semibold text-slate-800">Importing products…</p>
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
            <div id="import-bar" class="h-full rounded-full bg-indigo-600" style="width: 0%"></div>
        </div>
        <p id="import-count" class="mt-2 text-xs text-slate-500">Preparing the file</p>
        <button type="button" id="import-cancel" class="relative z-10 mt-5 inline-flex items-center justify-center rounded-lg border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">
            Cancel
        </button>
    </div>
</div>

<script>
(function () {
    const overlay = document.getElementById('import-progress');
    const percentEl = document.getElementById('import-percent');
    const bar = document.getElementById('import-bar');
    const ring = document.getElementById('import-ring');
    const statusEl = document.getElementById('import-status');
    const countEl = document.getElementById('import-count');
    const cancelBtn = document.getElementById('import-cancel');
    let active = null;

    const showOverlay = () => {
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
        overlay.setAttribute('aria-hidden', 'false');
    };

    const hideOverlay = () => {
        overlay.classList.add('hidden');
        overlay.classList.remove('flex');
        overlay.setAttribute('aria-hidden', 'true');
    };

    const paint = (percent, processed, total, label) => {
        if (active && active.cancelled) {
            return;
        }
        const safe = Math.max(0, Math.min(100, Number(percent) || 0));
        percentEl.textContent = safe + '%';
        bar.style.width = safe + '%';
        ring.style.background = 'conic-gradient(#4f46e5 ' + safe + '%, #e2e8f0 ' + safe + '%)';
        statusEl.textContent = label;
        countEl.textContent = total > 0 ? (processed + ' of ' + total + ' rows') : 'Preparing the file';
    };

    const finishCancelled = () => {
        statusEl.textContent = 'Import cancelled';
        countEl.textContent = 'Nothing was saved';
        setTimeout(() => { hideOverlay(); }, 900);
    };

    cancelBtn.addEventListener('click', () => {
        if (!active || active.cancelled || active.finished) {
            return;
        }
        active.cancelled = true;
        active.polling = false;
        cancelBtn.disabled = true;
        statusEl.textContent = 'Cancelling…';
        countEl.textContent = 'Stopping the import';
        active.request.abort();
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        fetch(active.cancelUrl, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            keepalive: true,
        }).catch(() => {});
        finishCancelled();
    });

    document.querySelectorAll('form[data-live-import]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const file = form.querySelector('input[type="file"]');
            if (!file || !file.files.length) {
                form.reportValidity();
                return;
            }

            const progressId = (crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2)).replace(/[^A-Za-z0-9\-]/g, '').slice(0, 80);
            active = {
                cancelled: false,
                finished: false,
                polling: true,
                request: new AbortController(),
                cancelUrl: (form.dataset.cancelUrl || '').replace('PROGRESS', progressId),
            };
            const run = active;
            const body = new FormData(form);
            body.set('progress_id', progressId);
            showOverlay();
            cancelBtn.disabled = false;
            paint(0, 0, 0, 'Importing products…');

            const progressUrl = form.dataset.progressUrl.replace('PROGRESS', progressId);
            const poll = async () => {
                while (run.polling && !run.cancelled) {
                    try {
                        const res = await fetch(progressUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                        if (res.ok && !run.cancelled) {
                            const data = await res.json();
                            paint(data.percent || 0, data.processed || 0, data.total || 0, data.status === 'done' ? 'Finishing…' : 'Importing products…');
                        }
                    } catch (e) {}
                    await new Promise((resolve) => setTimeout(resolve, 700));
                }
            };
            poll();

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch(form.action, {
                    method: 'POST',
                    body,
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token || '' },
                    credentials: 'same-origin',
                    signal: run.request.signal,
                });
                const data = await res.json().catch(() => ({}));
                run.polling = false;
                if (run.cancelled || data.cancelled) {
                    run.cancelled = true;
                    finishCancelled();
                    return;
                }
                if (!res.ok) {
                    paint(0, 0, 0, data.message || 'Import failed');
                    setTimeout(() => { hideOverlay(); }, 1600);
                    return;
                }
                run.finished = true;
                cancelBtn.disabled = true;
                paint(100, data.created + data.updated + data.skipped, data.created + data.updated + data.skipped, 'Import complete');
                countEl.textContent = data.created + ' created, ' + data.updated + ' updated, ' + data.skipped + ' skipped';
                setTimeout(() => window.location.reload(), 900);
            } catch (e) {
                run.polling = false;
                if (run.cancelled || (e && e.name === 'AbortError')) {
                    run.cancelled = true;
                    finishCancelled();
                    return;
                }
                paint(0, 0, 0, 'Import failed');
                setTimeout(() => { hideOverlay(); }, 1600);
            }
        });
    });
})();
</script>
@endsection
