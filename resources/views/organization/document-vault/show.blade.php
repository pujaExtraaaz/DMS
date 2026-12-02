@extends('layouts.dms')
@section('title', 'Document — '.$document->document_name)
@section('content')
<x-ui.page-header :title="$document->document_name">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('organization.document-vault.index')">Back</x-ui.button>
        @if($canDownload)
            <a href="{{ route('organization.document-vault.download', $document) }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Download</a>
            <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">Print</button>
        @endif
        @if($canEdit)
            <a href="{{ route('organization.document-vault.edit', $document) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">Edit</a>
        @endif
        @if($canDelete)
            <form method="POST" action="{{ route('organization.document-vault.destroy', $document) }}" onsubmit="return confirm('Delete this document from the vault?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">Delete</button>
            </form>
        @endif
    </x-slot>
</x-ui.page-header>

<x-ui.card>
    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div><dt class="text-xs text-slate-500">Name</dt><dd class="font-semibold">{{ $document->document_name }}</dd></div>
        <div><dt class="text-xs text-slate-500">Original File</dt><dd>{{ $document->original_file_name }}</dd></div>
        <div><dt class="text-xs text-slate-500">Type</dt><dd>{{ strtoupper($document->extension ?: '—') }} · {{ $document->mime_type ?: '—' }}</dd></div>
        <div><dt class="text-xs text-slate-500">Size</dt><dd>{{ $document->humanSize() }}</dd></div>
        <div><dt class="text-xs text-slate-500">Uploaded</dt><dd>{{ $document->created_at?->format('d M Y H:i') }}</dd></div>
        <div><dt class="text-xs text-slate-500">Uploaded By</dt><dd>{{ $document->uploader?->name ?? '—' }}</dd></div>
    </dl>
</x-ui.card>
@endsection
