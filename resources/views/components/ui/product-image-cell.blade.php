@props([
    'srcExpr' => "''",
    'titleExpr' => "'Product image'",
    'size' => 'md',
])

@php
    $dimPx = match ($size) {
        'sm' => 44,
        'lg' => 88,
        default => 72,
    };
@endphp

<div
    x-data="{ failed: false }"
    x-effect="(() => { void ({{ $srcExpr }}); failed = false; })()"
    class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 overflow-hidden"
    style="width: {{ $dimPx }}px; height: {{ $dimPx }}px; min-width: {{ $dimPx }}px; max-width: 100px; max-height: 100px;"
>
    <template x-if="{{ $srcExpr }} && !failed">
        <button
            type="button"
            @click="$dispatch('open-image-lightbox', { src: {{ $srcExpr }}, title: {{ $titleExpr }} || 'Product Image' })"
            class="flex items-center justify-center cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-indigo-500"
            style="width: 100%; height: 100%; padding: 3px;"
            title="Click to enlarge"
        >
            <img
                :src="{{ $srcExpr }}"
                :alt="{{ $titleExpr }} || 'Product image'"
                x-on:error="failed = true"
                style="width: 100%; height: 100%; max-width: 100%; max-height: 100%; object-fit: contain; display: block;"
            />
        </button>
    </template>
    <template x-if="!({{ $srcExpr }}) || failed">
        <div class="flex items-center justify-center text-slate-300" style="width: 100%; height: 100%;" title="No product image">
            <svg class="h-6 w-6" style="width: 24px; height: 24px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
            </svg>
        </div>
    </template>
</div>
