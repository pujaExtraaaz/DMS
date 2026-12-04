@extends('layouts.dms')
@section('title', 'Edit Document')
@section('content')
<x-ui.page-header title="Edit Document">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('organization.document-vault.show', $document)">Cancel</x-ui.button>
    </x-slot>
</x-ui.page-header>

@if($errors->any())
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<x-ui.card>
    <form method="POST" action="{{ route('organization.document-vault.update', $document) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Document Name</label>
            <input type="text" name="document_name" value="{{ old('document_name', $document->document_name) }}" required class="w-full rounded-lg border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Replace File (optional, max 2 MB)</label>
            <input type="file" name="document" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.png,.jpg,.jpeg,.webp" class="w-full text-sm">
            <p class="mt-1 text-[11px] text-slate-500">Current: {{ $document->original_file_name }} ({{ $document->humanSize() }})</p>
        </div>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Save</button>
    </form>
</x-ui.card>
@endsection
