@extends('layouts.dms')

@section('title', 'UOMs')

@section('content')
<div
    x-data="uomListingDelete({
        dependenciesUrlTemplate: @js(url('masters/uoms/__ID__/quick-dependencies')),
        destroyUrlTemplate: @js(url('masters/uoms/__ID__/quick-destroy')),
    })"
    x-on:click="handleListClick($event)"
>
    <div id="listing-container" data-dynamic-container>
        <x-ui.page-header title="UOMs" description="Manage UOM master data.">
            <x-slot name="actions">
                <x-ui.export-menu />
                <x-ui.button variant="secondary" :href="route('masters.bulk-import.index')">Bulk Import &amp; Mappings</x-ui.button>
                <x-ui.button variant="primary" :href="route('masters.uoms.create')">+ Add UOM</x-ui.button>
            </x-slot>
        </x-ui.page-header>

        <x-ui.card>
            <x-ui.table-toolbar
                :search="$search ?? request('search')"
                search-placeholder="Search UOM Name, Code..."
                :reset-url="route('masters.uoms.index')"
            >
                <x-slot name="filters">
                    <div class="min-w-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
                        <select
                            name="status"
                            data-dynamic-filter
                            data-no-search
                            class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                        >
                            <option value="">All Statuses</option>
                            <option value="active" @selected(request('status') === 'active')>Active</option>
                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                        </select>
                    </div>
                </x-slot>
            </x-ui.table-toolbar>

            <x-ui.table>
                <x-slot name="head">
                    <tr>
                        <x-ui.sortable-th column="name" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                            UOM Name
                        </x-ui.sortable-th>
                        <x-ui.sortable-th column="code" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                            Code
                        </x-ui.sortable-th>
                        <x-ui.sortable-th column="is_active" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                            Status
                        </x-ui.sortable-th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold tracking-wider text-gray-500">Actions</th>
                    </tr>
                </x-slot>
                @forelse ($items as $item)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $item->name }}</td>
                        <td class="px-6 py-4 text-sm font-mono text-gray-600">{{ $item->code ?: '—' }}</td>
                        <td class="px-6 py-4 text-sm">
                            <x-ui.badge :variant="$item->is_active ? 'success' : 'default'">{{ $item->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                        </td>
                        <td class="px-6 py-4 text-right text-sm space-x-2">
                            <x-ui.button variant="ghost" size="sm" :href="route('masters.uoms.edit', $item)">Edit</x-ui.button>
                            <button
                                type="button"
                                data-uom-delete
                                data-uom-id="{{ $item->id }}"
                                data-uom-label="{{ trim($item->name.($item->code ? ' ('.$item->code.')' : '')) }}"
                                class="inline-flex items-center justify-center font-medium rounded-lg transition focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed bg-red-600 text-white hover:bg-red-700 focus:ring-red-500 shadow-sm px-3 py-1.5 text-xs gap-1.5"
                            >Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-0">
                            <x-ui.empty-state
                                title="No matching UOMs found"
                                description="Try clearing search or filters to see more results."
                                class="border-0 rounded-none py-10"
                            >
                                <x-slot name="action">
                                    <a href="{{ route('masters.uoms.index') }}" data-reset-filters class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                                        Reset Filters
                                    </a>
                                </x-slot>
                            </x-ui.empty-state>
                        </td>
                    </tr>
                @endforelse
            </x-ui.table>
            <div class="mt-4">{{ $items->links() }}</div>
        </x-ui.card>
    </div>

    <div x-show="deleteOpen" x-cloak class="fixed inset-0 z-[70] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="masters-uom-delete-title">
        <div class="fixed inset-0 bg-slate-900/60" x-on:click="closeDelete()"></div>
        <div class="relative flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg rounded-xl border border-slate-200 bg-white shadow-2xl" x-on:click.stop>
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 id="masters-uom-delete-title" class="text-base font-semibold text-slate-900">Delete UOM</h3>
                    <button type="button" x-on:click="closeDelete()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" title="Close">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="space-y-3 px-6 py-5 max-h-[70vh] overflow-y-auto">
                    <p class="text-sm text-slate-700">
                        Delete <span class="font-semibold" x-text="selectedLabel"></span>?
                    </p>

                    <div x-show="deleteSteps.length > 0" x-cloak class="rounded-lg border border-amber-200 bg-amber-50 p-3 space-y-3">
                        <p class="text-xs font-semibold text-amber-950">
                            Clear these dependencies first (in this order), then click Try again:
                        </p>
                        <div class="space-y-3">
                            <template x-for="step in deleteSteps" :key="'masters-uom-step-' + step.step">
                                <div class="rounded-md border border-amber-100 bg-white/80 p-2.5">
                                    <div class="flex items-start gap-2">
                                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-500 text-[11px] font-bold text-white" x-text="step.step"></span>
                                        <div class="min-w-0 flex-1 space-y-1">
                                            <p class="text-xs font-semibold text-slate-900" x-text="step.title"></p>
                                            <p class="text-[11px] text-slate-600" x-text="step.why"></p>
                                            <p class="text-[11px] font-medium text-slate-800" x-text="'What to do: ' + step.how"></p>
                                            <div class="pt-1 space-y-1" x-show="step.items && step.items.length">
                                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Depends on</p>
                                                <template x-for="(item, idx) in step.items" :key="'masters-uom-item-' + step.step + '-' + idx">
                                                    <div class="text-[11px] text-slate-700">
                                                        <a x-show="item.url" :href="item.url" target="_blank" rel="noopener"
                                                           class="text-indigo-600 hover:text-indigo-800 hover:underline" x-text="(idx + 1) + '. ' + item.label"></a>
                                                        <span x-show="!item.url" x-text="(idx + 1) + '. ' + item.label"></span>
                                                    </div>
                                                </template>
                                            </div>
                                            <a x-show="step.link" :href="step.link" target="_blank" rel="noopener"
                                               class="inline-flex items-center gap-1 pt-1 text-[11px] font-semibold text-indigo-600 hover:text-indigo-800"
                                               x-text="step.link_label || 'Open list'"></a>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <p class="text-xs text-rose-600" x-show="deleteError && deleteSteps.length === 0" x-text="deleteError"></p>
                    <p class="text-xs text-slate-500" x-show="!deleteSteps.length && !deleteError && !deleteLoading">
                        If nothing else uses this UOM, it will be removed from the master list.
                    </p>
                    <p class="text-xs text-slate-500" x-show="deleteLoading">Checking dependencies…</p>
                </div>
                <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-6 py-4">
                    <button type="button" x-on:click="closeDelete()" :disabled="deleteSaving" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button type="button" x-on:click="confirmDelete()" :disabled="deleteSaving || deleteLoading"
                            class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-500 disabled:opacity-50"
                            x-text="deleteSaving ? 'Deleting...' : (deleteSteps.length ? 'Try again' : 'Delete')"></button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('uomListingDelete', (config = {}) => ({
        dependenciesUrlTemplate: config.dependenciesUrlTemplate || '',
        destroyUrlTemplate: config.destroyUrlTemplate || '',
        deleteOpen: false,
        deleteSaving: false,
        deleteLoading: false,
        deleteError: '',
        deleteSteps: [],
        selectedId: '',
        selectedLabel: '',

        handleListClick(event) {
            const btn = event.target.closest('[data-uom-delete]');
            if (!btn) return;
            event.preventDefault();
            this.openDelete({
                id: btn.getAttribute('data-uom-id') || '',
                label: btn.getAttribute('data-uom-label') || 'this UOM',
            });
        },

        openDelete(uom) {
            this.selectedId = String(uom?.id || '');
            this.selectedLabel = uom?.label || 'this UOM';
            this.deleteOpen = true;
            this.deleteError = '';
            this.deleteSteps = [];
            this.loadDependencies();
        },

        closeDelete() {
            if (this.deleteSaving) return;
            this.deleteOpen = false;
        },

        normalizeSteps(steps) {
            return (Array.isArray(steps) ? steps : []).map((step, i) => ({
                step: step.step ?? (i + 1),
                title: step.title || ('Step ' + (i + 1)),
                why: step.why || '',
                how: step.how || '',
                items: Array.isArray(step.items) ? step.items : [],
                link: step.link || '',
                link_label: step.link_label || 'Open',
            }));
        },

        async loadDependencies() {
            if (!this.selectedId || !this.dependenciesUrlTemplate) return;
            this.deleteLoading = true;
            const url = this.dependenciesUrlTemplate.replace('__ID__', this.selectedId);
            try {
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await response.json().catch(() => ({}));
                this.deleteSteps = this.normalizeSteps(data.steps);
                this.deleteError = data.message || '';
            } catch (e) {
                this.deleteSteps = [];
                this.deleteError = 'Could not check UOM dependencies.';
            } finally {
                this.deleteLoading = false;
            }
        },

        async confirmDelete() {
            if (!this.selectedId || !this.destroyUrlTemplate || this.deleteLoading) return;
            this.deleteSaving = true;
            this.deleteError = '';
            this.deleteSteps = [];

            const url = this.destroyUrlTemplate.replace('__ID__', this.selectedId);
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            let data = {};
            let response;

            try {
                response = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                data = await response.json().catch(() => ({}));
            } catch (e) {
                this.deleteSaving = false;
                this.deleteError = 'Could not delete the UOM.';
                return;
            }

            this.deleteSaving = false;

            if (!response.ok || !data.success) {
                this.deleteSteps = this.normalizeSteps(data.steps);
                this.deleteError = data.message
                    || (this.deleteSteps.length
                        ? 'Clear these dependencies first (in order), then try Delete again.'
                        : 'Could not delete the UOM.');
                return;
            }

            this.deleteOpen = false;
            window.location.reload();
        },
    }));
});
</script>
@endpush
