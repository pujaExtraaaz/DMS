@extends('layouts.dms')
@section('title', 'Document Vault')
@section('content')
@php
    $mode = in_array($viewMode ?? 'grid', ['grid', 'list'], true) ? $viewMode : 'grid';
@endphp

<div
    class="space-y-5"
    x-data="{
        mode: @js($mode),
        setMode(next) {
            this.mode = next;
            const url = new URL(window.location.href);
            url.searchParams.set('mode', next);
            window.history.replaceState({}, '', url);
        }
    }"
>
    <x-ui.page-header title="Document Vault" description="Secure company documents · max {{ $maxDocuments }} files · 2 MB each">
        <x-slot name="actions">
            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 shadow-sm">
                <button
                    type="button"
                    @click="setMode('grid')"
                    :class="mode === 'grid' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-50'"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                >Grid</button>
                <button
                    type="button"
                    @click="setMode('list')"
                    :class="mode === 'list' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-50'"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                >List</button>
            </div>
        </x-slot>
    </x-ui.page-header>

    @if(session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc list-inside space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @if($canUpload)
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Upload document</h2>
                    <p class="text-xs text-slate-500">{{ $documents->count() }} of {{ $maxDocuments }} slots used</p>
                </div>
            </div>
            <div class="p-4">
                @if($documents->count() >= $maxDocuments)
                    <p class="text-sm text-amber-700">Document Vault limit reached ({{ $maxDocuments }}). Delete a document to free a slot.</p>
                @else
                    <form
                        method="POST"
                        action="{{ route('organization.document-vault.store') }}"
                        enctype="multipart/form-data"
                        class="space-y-4"
                        x-data="{
                            uploading: false,
                            fileName: '',
                            dragging: false,
                            error: '',
                            onFiles(files) {
                                this.error = '';
                                const file = files?.[0];
                                if (!file) return;
                                if (file.size > {{ (int) $maxBytes }}) {
                                    this.error = 'Maximum file size allowed is 2 MB.';
                                    this.fileName = '';
                                    this.$refs.fileInput.value = '';
                                    return;
                                }
                                const dt = new DataTransfer();
                                dt.items.add(file);
                                this.$refs.fileInput.files = dt.files;
                                this.fileName = file.name;
                            }
                        }"
                        @submit="uploading = true"
                    >
                        @csrf
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                            <div class="md:col-span-4">
                                <label class="mb-1 block text-xs font-semibold text-slate-600">Document name</label>
                                <input type="text" name="document_name" value="{{ old('document_name') }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Optional — defaults to file name">
                            </div>
                            <div class="md:col-span-5">
                                <label class="mb-1 block text-xs font-semibold text-slate-600">File (max 2 MB)</label>
                                <input
                                    x-ref="fileInput"
                                    type="file"
                                    name="document"
                                    required
                                    accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.png,.jpg,.jpeg,.webp"
                                    class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                                    @change="onFiles($event.target.files)"
                                >
                            </div>
                            <div class="md:col-span-3">
                                <button type="submit" :disabled="uploading" class="inline-flex w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                                    <span x-show="!uploading">Upload</span>
                                    <span x-show="uploading" x-cloak>Uploading…</span>
                                </button>
                            </div>
                        </div>

                        <div
                            class="rounded-xl border-2 border-dashed px-4 py-8 text-center transition"
                            :class="dragging ? 'border-indigo-400 bg-indigo-50' : 'border-slate-300 bg-slate-50/70'"
                            @dragover.prevent="dragging = true"
                            @dragleave.prevent="dragging = false"
                            @drop.prevent="dragging = false; onFiles($event.dataTransfer.files)"
                            @click="$refs.fileInput.click()"
                        >
                            <p class="text-sm font-semibold text-slate-700">Drag &amp; drop a file here</p>
                            <p class="mt-1 text-xs text-slate-500">or click to browse · PDF, DOC, XLS, images · max 2 MB</p>
                            <p class="mt-2 truncate text-xs font-medium text-indigo-700" x-show="fileName" x-text="fileName" x-cloak></p>
                            <p class="mt-2 text-xs font-semibold text-rose-600" x-show="error" x-text="error" x-cloak></p>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif

    @if($documents->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <p class="text-sm font-semibold text-slate-800">No documents yet</p>
            <p class="mt-1 text-xs text-slate-500">Upload PDFs, Office files or images to the vault.</p>
        </div>
    @else
        {{-- List --}}
        <div x-show="mode === 'list'" x-cloak class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">S.No.</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Name</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Type</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">File Size</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Username</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($documents as $i => $doc)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-3 text-slate-500">{{ $i + 1 }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $doc->document_name }}</td>
                                <td class="px-4 py-3"><span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-slate-600">{{ $doc->extension ?: 'file' }}</span></td>
                                <td class="px-4 py-3 text-slate-600">{{ $doc->humanSize() }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $doc->created_at?->format('d M Y') }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $doc->uploader?->name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('organization.document-vault.show', $doc) }}" class="text-xs font-semibold text-indigo-600 hover:underline">View</a>
                                        @if($canEdit)
                                            <a href="{{ route('organization.document-vault.edit', $doc) }}" class="text-xs font-semibold text-slate-600 hover:underline">Edit</a>
                                        @endif
                                        @if($canDelete)
                                            <form method="POST" action="{{ route('organization.document-vault.destroy', $doc) }}" onsubmit="return confirm('Delete this document from the vault?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Grid --}}
        <div x-show="mode === 'grid'" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($documents as $doc)
                <div class="flex flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-[11px] font-bold uppercase tracking-wide text-indigo-700">
                            {{ strtoupper($doc->extension ?: 'FILE') }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="truncate text-sm font-semibold text-slate-900" title="{{ $doc->document_name }}">{{ $doc->document_name }}</h3>
                            <p class="mt-1 text-xs text-slate-500">{{ $doc->humanSize() }} · {{ $doc->created_at?->format('d M Y') }}</p>
                            <p class="text-xs text-slate-500">By {{ $doc->uploader?->name ?? '—' }}</p>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                        <a href="{{ route('organization.document-vault.show', $doc) }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">View</a>
                        @if($canEdit)
                            <a href="{{ route('organization.document-vault.edit', $doc) }}" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                        @endif
                        @if($canDelete)
                            <form method="POST" action="{{ route('organization.document-vault.destroy', $doc) }}" onsubmit="return confirm('Delete this document from the vault?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">Delete</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
