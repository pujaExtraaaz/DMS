@extends('layouts.dms')
@section('title', 'Region Brand Policies')
@section('content')
<div
    x-data="regionPolicyIndex({
        selectedAreaId: @js((string) request('area_id', '')),
        storeAreaUrl: @js(route('region-policies.areas.quick-store')),
        csrf: @js(csrf_token()),
    })"
>
<x-ui.page-header title="Region Brand Policies">
    <x-slot name="actions">
        <form method="GET" class="flex gap-2 items-center">
            <select name="area_id" x-ref="areaSelect" x-model="selectedAreaId" class="rounded-lg border-gray-300 text-sm">
                <option value="">All regions</option>
                @foreach($areas as $area)
                    <option value="{{ $area->id }}" @selected(request('area_id')==$area->id)>{{ $area->name }}</option>
                @endforeach
            </select>
            <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
        </form>
        <button type="button" @click="openAreaModal()" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            + Add Region / Area
        </button>
        <x-ui.button variant="primary" :href="route('region-policies.create')">Add Policy</x-ui.button>
    </x-slot>
</x-ui.page-header>
<x-ui.card>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50"><tr>
                <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Region</th>
                <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Brand</th>
                <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Allowed</th>
                <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Max Discount %</th>
                <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Status</th>
                <th class="px-3 py-2"></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($items as $item)
                    <tr>
                        <td class="px-3 py-2">{{ $item->area?->name }}</td>
                        <td class="px-3 py-2">{{ $item->brand?->name }}</td>
                        <td class="px-3 py-2">{{ $item->is_allowed ? 'Yes' : 'No' }}</td>
                        <td class="px-3 py-2">{{ $item->max_discount_percent ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $item->is_active ? 'Active' : 'Inactive' }}</td>
                        <td class="px-3 py-2 text-right"><x-ui.button variant="secondary" size="sm" :href="route('region-policies.edit', $item)">Edit</x-ui.button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">No policies configured.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-ui.card>

<div x-show="areaModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" @keydown.escape.window="closeAreaModal()">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-slate-900/50" @click="closeAreaModal()"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" @click.stop>
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-semibold text-slate-800">Add Region / Area</h3>
                <button type="button" @click="closeAreaModal()" class="text-slate-400 hover:text-slate-600">Close</button>
            </div>
            <div x-show="areaError" x-cloak class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700" x-text="areaError"></div>
            <div class="mt-4 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Name *</label>
                    <input
                        type="text"
                        x-model="areaName"
                        x-ref="areaInput"
                        maxlength="255"
                        @keydown.enter.prevent="saveArea()"
                        class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        placeholder="e.g. North Zone"
                    >
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="closeAreaModal()" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-medium text-slate-700">Cancel</button>
                    <button type="button" @click="saveArea()" :disabled="areaSaving" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white disabled:opacity-50">
                        <span x-text="areaSaving ? 'Saving...' : 'Save'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
function regionPolicyIndex(config) {
    return {
        selectedAreaId: config.selectedAreaId || '',
        storeAreaUrl: config.storeAreaUrl,
        csrf: config.csrf,
        areaModalOpen: false,
        areaName: '',
        areaError: '',
        areaSaving: false,

        openAreaModal() {
            this.areaName = '';
            this.areaError = '';
            this.areaModalOpen = true;
            this.$nextTick(() => this.$refs.areaInput?.focus());
        },

        closeAreaModal() {
            this.areaModalOpen = false;
            this.areaError = '';
        },

        upsertAreaOption(item) {
            const select = this.$refs.areaSelect;
            if (!select) return;
            let option = select.querySelector(`option[value="${item.id}"]`);
            if (!option) {
                option = document.createElement('option');
                option.value = item.id;
                select.appendChild(option);
            }
            option.textContent = item.name;
            const blank = select.querySelector('option[value=""]');
            const options = [...select.querySelectorAll('option')].filter((row) => row.value !== '');
            options.sort((a, b) => a.textContent.localeCompare(b.textContent));
            select.innerHTML = '';
            if (blank) select.appendChild(blank);
            options.forEach((row) => select.appendChild(row));
        },

        async saveArea() {
            const name = (this.areaName || '').trim();
            if (!name) {
                this.areaError = 'Region / area name is required.';
                return;
            }

            this.areaSaving = true;
            this.areaError = '';
            try {
                const response = await fetch(this.storeAreaUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({ name }),
                });
                const data = await response.json();
                if (!response.ok || !data.success) {
                    this.areaError = data.message || 'Failed to create region / area.';
                    return;
                }

                const item = { id: String(data.item.id), name: data.item.name };
                this.upsertAreaOption(item);
                this.selectedAreaId = item.id;
                this.closeAreaModal();
            } catch (e) {
                this.areaError = 'An error occurred while saving. Please try again.';
            } finally {
                this.areaSaving = false;
            }
        },
    };
}
</script>
@endpush
