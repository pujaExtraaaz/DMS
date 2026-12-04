@extends('layouts.dms')
@section('title', $item->exists ? 'Edit Region Policy' : 'Create Region Policy')
@section('content')
<div
    x-data="regionPolicyForm({
        selectedAreaId: @js((string) old('area_id', $item->area_id ?? '')),
        storeAreaUrl: @js(route('region-policies.areas.quick-store')),
        csrf: @js(csrf_token()),
    })"
>
    <x-ui.page-header :title="$item->exists ? 'Edit Region Policy' : 'Create Region Policy'">
        <x-slot name="actions"><x-ui.button variant="secondary" :href="route('region-policies.index')">Back</x-ui.button></x-slot>
    </x-ui.page-header>
    <x-ui.card>
    <form method="POST" action="{{ $item->exists ? route('region-policies.update', $item) : route('region-policies.store') }}" class="space-y-4 max-w-2xl">
        @csrf
        @if($item->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <label for="area_id" class="block text-sm font-medium text-gray-700">
                        Region / Area <span class="text-red-500">*</span>
                    </label>
                    <button type="button" @click="openAreaModal()" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 hover:underline">
                        + Add Region / Area
                    </button>
                </div>
                <select
                    id="area_id"
                    name="area_id"
                    required
                    x-ref="areaSelect"
                    x-model="selectedAreaId"
                    class="block w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">Select region / area</option>
                    @foreach($areas as $area)
                        <option value="{{ $area->id }}" @selected(old('area_id', $item->area_id)==$area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>
                @error('area_id')
                    <p class="text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <x-ui.select name="brand_id" label="Brand" required>
                @foreach($brands as $brand)
                    <option value="{{ $brand->id }}" @selected(old('brand_id', $item->brand_id)==$brand->id)>{{ $brand->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input name="max_discount_percent" label="Max Discount %" type="number" step="0.01" :value="old('max_discount_percent', $item->max_discount_percent)" />
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
            <textarea name="notes" rows="3" class="block w-full rounded-lg border-gray-300 text-sm">{{ old('notes', $item->notes) }}</textarea>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_allowed" value="1" @checked(old('is_allowed', $item->is_allowed ?? true)) class="rounded border-gray-300 text-indigo-600"> Allowed in region</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="requires_approval" value="1" @checked(old('requires_approval', $item->requires_approval ?? false)) class="rounded border-gray-300 text-indigo-600"> Requires approval</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true)) class="rounded border-gray-300 text-indigo-600"> Active</label>
        <x-ui.button type="submit" variant="primary">Save</x-ui.button>
    </form>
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
function regionPolicyForm(config) {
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
            const options = [...select.querySelectorAll('option')].filter((row) => row.value !== '');
            options.sort((a, b) => a.textContent.localeCompare(b.textContent));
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
