@extends('layouts.dms')
@section('title', 'Warehouses')
@section('content')
<div id="listing-container" data-dynamic-container x-data="warehouseIndex()">
    <x-ui.page-header title="Warehouses">
        <x-slot name="actions">
            <x-ui.export-menu />
            <x-ui.button variant="primary" :href="route('organization.warehouses.create')">+ Add Warehouse</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.table-toolbar
            :search="$search ?? request('search')"
            search-placeholder="Search warehouse name..."
            :reset-url="route('organization.warehouses.index')"
        >
            <x-slot name="filters">
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Company</label>
                    <select
                        name="company_id"
                        data-dynamic-filter
                        class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">All Companies</option>
                        @foreach($companies ?? [] as $comp)
                            <option value="{{ $comp->id }}" @selected(request('company_id') == $comp->id)>{{ $comp->name }}</option>
                        @endforeach
                    </select>
                </div>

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

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <x-ui.sortable-th column="name" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                            Name
                        </x-ui.sortable-th>
                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-500">Company Name</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-500">Branch Name</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-500">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-500">City / State</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-500">Default</th>
                        <x-ui.sortable-th column="is_active" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                            Status
                        </x-ui.sortable-th>
                        <th class="px-4 py-3 text-right text-xs font-semibold tracking-wider text-slate-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($items as $item)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->company?->name ?: '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->branch?->name ?: '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->warehouse_type ?: '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                @php
                                    $cityState = collect([$item->city, $item->state])->filter()->implode(', ');
                                @endphp
                                {{ $cityState !== '' ? $cityState : '—' }}
                            </td>
                            <td class="px-4 py-3">
                                @if($item->is_default)
                                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">Default</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $item->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-ui.button variant="secondary" size="sm" :href="route('organization.warehouses.show', $item)" title="View Warehouse" aria-label="View Warehouse">View</x-ui.button>
                                    <x-ui.button variant="secondary" size="sm" :href="route('organization.warehouses.edit', $item)" title="Edit Warehouse" aria-label="Edit Warehouse">Edit</x-ui.button>
                                    <button type="button"
                                            @click="promptDelete('{{ $item->id }}', '{{ addslashes($item->name) }}', '{{ addslashes($item->company?->name ?? '—') }}', '{{ addslashes($item->branch?->name ?? '—') }}')"
                                            class="inline-flex items-center gap-1 font-medium rounded-lg transition focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-40 disabled:cursor-not-allowed bg-red-600 text-white hover:bg-red-700 focus:ring-red-500 shadow-xs px-2.5 py-1.5 text-xs"
                                            title="Delete Warehouse"
                                            aria-label="Delete Warehouse"
                                            data-delete-warehouse="{{ $item->id }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                        <span>Delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-0">
                                <x-ui.empty-state
                                    title="No matching warehouses found"
                                    description="Try clearing search or filters to see more results."
                                    class="border-0 rounded-none py-10"
                                >
                                    <x-slot name="action">
                                        <a href="{{ route('organization.warehouses.index') }}" data-reset-filters class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                                            Reset Filters
                                        </a>
                                    </x-slot>
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $items->links() }}</div>
    </x-ui.card>

    <!-- Delete Confirmation Modal (with dependency steps) -->
    <div x-show="showDeleteModal"
         x-cloak
         class="fixed inset-0 z-[70] overflow-y-auto"
         role="dialog" aria-modal="true" aria-labelledby="modal-title"
         @keydown.escape.window="cancelDelete()">
        <div class="fixed inset-0 bg-slate-900/60" @click="cancelDelete()"></div>
        <div class="relative flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg rounded-xl border border-slate-200 bg-white shadow-2xl" @click.stop>
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 id="modal-title" class="text-base font-semibold text-slate-900">Delete Warehouse</h3>
                    <button type="button" @click="cancelDelete()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" title="Close">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="space-y-3 px-6 py-5 max-h-[70vh] overflow-y-auto">
                    <p class="text-sm text-slate-700">
                        Delete <span class="font-semibold" x-text="deletingWarehouseName"></span>?
                    </p>
                    <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-100 space-y-1 text-xs" x-show="deletingWarehouseName">
                        <div class="flex items-center justify-between" x-show="deletingCompanyName && deletingCompanyName !== '—'">
                            <span class="text-slate-500 font-medium">Company:</span>
                            <span class="text-slate-800 font-semibold" x-text="deletingCompanyName"></span>
                        </div>
                        <div class="flex items-center justify-between" x-show="deletingBranchName && deletingBranchName !== '—'">
                            <span class="text-slate-500 font-medium">Branch:</span>
                            <span class="text-slate-800 font-semibold" x-text="deletingBranchName"></span>
                        </div>
                    </div>

                    <div x-show="deleteSteps.length > 0" x-cloak class="rounded-lg border border-amber-200 bg-amber-50 p-3 space-y-3">
                        <p class="text-xs font-semibold text-amber-950">
                            Clear these dependencies first (in this order), then click Try again:
                        </p>
                        <div class="space-y-3">
                            <template x-for="step in deleteSteps" :key="'wh-step-' + step.step">
                                <div class="rounded-md border border-amber-100 bg-white/80 p-2.5">
                                    <div class="flex items-start gap-2">
                                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-500 text-[11px] font-bold text-white" x-text="step.step"></span>
                                        <div class="min-w-0 flex-1 space-y-1">
                                            <p class="text-xs font-semibold text-slate-900" x-text="step.title"></p>
                                            <p class="text-[11px] text-slate-600" x-text="step.why"></p>
                                            <p class="text-[11px] font-medium text-slate-800" x-text="'What to do: ' + step.how"></p>
                                            <div class="pt-1 space-y-1" x-show="step.items && step.items.length">
                                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Depends on</p>
                                                <template x-for="(item, idx) in step.items" :key="'wh-item-' + step.step + '-' + idx">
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
                        If nothing else uses this warehouse, it will be removed.
                    </p>
                    <p class="text-xs text-slate-500" x-show="deleteLoading">Checking dependencies…</p>
                </div>
                <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-6 py-4">
                    <button type="button" @click="cancelDelete()" :disabled="isDeleting" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button type="button" @click="executeDelete()" :disabled="isDeleting || deleteLoading"
                            class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-500 disabled:opacity-50"
                            x-text="isDeleting ? 'Deleting...' : (deleteSteps.length ? 'Try again' : 'Delete')"></button>
                </div>
            </div>
        </div>
    </div>

    <!-- Notification Toast -->
    <div x-show="notification.show"
         x-cloak
         x-transition
         class="fixed bottom-4 right-4 z-50 max-w-sm rounded-lg p-4 shadow-lg text-white text-sm"
         :class="notification.type === 'success' ? 'bg-emerald-600' : 'bg-red-600'">
        <div class="flex items-center gap-2">
            <span x-text="notification.message"></span>
            <button type="button" @click="notification.show = false" class="ml-auto text-white/80 hover:text-white">&times;</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function warehouseIndex() {
    return {
        showDeleteModal: false,
        isDeleting: false,
        deleteLoading: false,
        deleteError: '',
        deleteSteps: [],
        deletingWarehouseId: null,
        deletingWarehouseName: '',
        deletingCompanyName: '',
        deletingBranchName: '',
        dependenciesUrlTemplate: @js(url('organization/warehouses/__ID__/quick-dependencies')),
        notification: {
            show: false,
            type: 'success',
            message: '',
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

        promptDelete(id, name, companyName, branchName) {
            this.deletingWarehouseId = id;
            this.deletingWarehouseName = name;
            this.deletingCompanyName = companyName || '—';
            this.deletingBranchName = branchName || '—';
            this.deleteError = '';
            this.deleteSteps = [];
            this.showDeleteModal = true;
            this.loadDependencies();
        },

        async loadDependencies() {
            if (!this.deletingWarehouseId || !this.dependenciesUrlTemplate) return;
            this.deleteLoading = true;
            const url = this.dependenciesUrlTemplate.replace('__ID__', this.deletingWarehouseId);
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
                this.deleteError = 'Could not check warehouse dependencies.';
            } finally {
                this.deleteLoading = false;
            }
        },

        cancelDelete() {
            if (this.isDeleting) return;
            this.showDeleteModal = false;
            this.deletingWarehouseId = null;
            this.deletingWarehouseName = '';
            this.deletingCompanyName = '';
            this.deletingBranchName = '';
            this.deleteError = '';
            this.deleteSteps = [];
        },

        async executeDelete() {
            if (!this.deletingWarehouseId || this.isDeleting || this.deleteLoading) return;
            this.isDeleting = true;
            this.deleteError = '';
            this.deleteSteps = [];

            const url = `{{ url('organization/warehouses') }}/${this.deletingWarehouseId}`;
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    }
                });

                const data = await response.json().catch(() => ({}));

                if (response.ok && data.success) {
                    this.showDeleteModal = false;
                    this.showNotification('success', data.message || 'Warehouse deleted successfully.');

                    const rows = document.querySelectorAll('#listing-container tbody tr:not([data-empty])');
                    const currentUrl = new URL(window.location.href);
                    let currentPage = parseInt(currentUrl.searchParams.get('page') || '1', 10);

                    if (rows.length <= 1 && currentPage > 1) {
                        currentUrl.searchParams.set('page', currentPage - 1);
                        window.history.replaceState(null, '', currentUrl.toString());
                    }

                    await this.refreshList();
                } else {
                    this.deleteSteps = this.normalizeSteps(data.steps);
                    this.deleteError = data.message
                        || (this.deleteSteps.length
                            ? 'Clear these dependencies first (in order), then try Delete again.'
                            : 'Failed to delete warehouse.');
                }
            } catch (err) {
                console.error('Delete error:', err);
                this.deleteError = 'A network error occurred while deleting the warehouse.';
            } finally {
                this.isDeleting = false;
            }
        },

        async refreshList() {
            const container = document.querySelector('#listing-container');
            if (!container) return;
            const currentUrl = new URL(window.location.href);

            try {
                const refreshRes = await fetch(currentUrl.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-DMS-Dynamic': '1',
                    }
                });

                if (refreshRes.ok) {
                    const html = await refreshRes.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const newContainer = doc.querySelector('#listing-container');
                    if (newContainer) {
                        container.innerHTML = newContainer.innerHTML;
                        window.history.replaceState(null, '', currentUrl.toString());
                        if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                            window.Alpine.initTree(container);
                        }
                    } else {
                        window.location.href = currentUrl.toString();
                    }
                } else {
                    window.location.href = currentUrl.toString();
                }
            } catch (e) {
                console.error('Refresh list error:', e);
                window.location.href = currentUrl.toString();
            }
        },

        showNotification(type, message) {
            this.notification = { show: true, type, message };
            setTimeout(() => {
                this.notification.show = false;
            }, 6000);
        }
    };
}
</script>
@endpush
@endsection
