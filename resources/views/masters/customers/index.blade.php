@extends('layouts.dms')
@section('title', 'Parties')
@section('content')
<div id="listing-container" data-dynamic-container x-data="partyIndex()">
    <x-ui.page-header title="Parties">
        <x-slot name="actions">
            <x-ui.export-menu />
            <x-ui.button variant="primary" :href="route('masters.customers.create')">+ Add Party</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card>
        @php
            $selectedTagIds = collect($selectedTagIds ?? request('customer_type_ids', []))
                ->when(request()->filled('customer_type_id'), fn ($c) => $c->push(request('customer_type_id')))
                ->map(fn ($id) => (string) $id)
                ->filter()
                ->unique()
                ->values();
            $partyFiltersActive = request()->anyFilled([
                'search', 'party_id', 'party_type', 'area_id', 'city', 'customer_type_id', 'customer_type_ids',
                'business_group_id', 'salesperson_id', 'status', 'credit_status',
            ]);
        @endphp

        <form method="GET" action="{{ route('masters.customers.index') }}" id="partyFilterForm" class="mb-4 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5">
            <input type="hidden" name="sort" value="{{ $sort ?? request('sort', 'name') }}">
            <input type="hidden" name="direction" value="{{ $direction ?? request('direction', 'asc') }}">
            <input type="hidden" name="party_id" value="{{ request('party_id', $selectedPartyId ?? '') }}">

            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative flex-1">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <input
                        type="text"
                        name="search"
                        id="partyGlobalSearchInput"
                        value="{{ request('search', $search ?? '') }}"
                        placeholder="Search Name, Phone, GSTIN, Email, Code..."
                        class="w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-10 text-xs text-slate-800 placeholder-slate-400 shadow-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @if(request('search') || ($search ?? false))
                        <button
                            type="button"
                            onclick="document.getElementById('partyGlobalSearchInput').value = ''; document.getElementById('partyFilterForm').submit();"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
                            title="Clear search"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="filtersExpanded = !filtersExpanded"
                        class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold shadow-xs transition whitespace-nowrap focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        :class="filtersExpanded ? 'border-indigo-400 bg-indigo-50 text-indigo-950 font-bold' : 'border-slate-300 bg-white text-slate-900 hover:bg-slate-50 hover:border-slate-400'"
                    >
                        <svg class="h-4 w-4 shrink-0" :class="filtersExpanded ? 'text-indigo-700' : 'text-slate-800'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter Options</span>
                        <svg class="h-3 w-3 shrink-0 transition-transform" :class="[filtersExpanded ? 'rotate-180 text-indigo-700' : 'text-slate-700']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <button
                        type="submit"
                        class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 whitespace-nowrap"
                    >
                        <svg class="h-3.5 w-3.5 shrink-0 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <span>Apply</span>
                    </button>

                    @if($partyFiltersActive)
                        <a
                            href="{{ route('masters.customers.index', ['reset_filters' => 1]) }}"
                            class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-50 hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 whitespace-nowrap"
                            title="Reset all filters"
                        >
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </div>

            @php
                $partyFilterControlClass = 'box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
            @endphp
            <div x-show="filtersExpanded" x-cloak class="mt-3 grid grid-cols-2 gap-2.5 border-t border-slate-200/60 pt-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7">
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Party Type</label>
                    <select name="party_type" data-no-search class="{{ $partyFilterControlClass }}">
                        <option value="">All Types</option>
                        @foreach([\App\Domains\Master\Models\Customer::PARTY_TYPE_SUNDRY_DEBTORS => 'Sundry Debtors', \App\Domains\Master\Models\Customer::PARTY_TYPE_SUNDRY_CREDITORS => 'Sundry Creditors', \App\Domains\Master\Models\Customer::PARTY_TYPE_BOTH => 'Both'] as $val => $label)
                            <option value="{{ $val }}" @selected(request('party_type') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Area</label>
                    <select name="area_id" data-no-search class="{{ $partyFilterControlClass }}">
                        <option value="">All Areas</option>
                        @foreach($areas ?? [] as $a)
                            <option value="{{ $a->id }}" @selected((string) request('area_id') === (string) $a->id)>{{ $a->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">City</label>
                    <input
                        type="text"
                        name="city"
                        value="{{ request('city') }}"
                        placeholder="Filter city..."
                        list="partyCityList"
                        class="{{ $partyFilterControlClass }}"
                    >
                    <datalist id="partyCityList">
                        @foreach($cities ?? [] as $city)
                            <option value="{{ $city }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Business Group</label>
                    <select name="business_group_id" data-no-search class="{{ $partyFilterControlClass }}">
                        <option value="">All Groups</option>
                        @foreach($businessGroups ?? [] as $bg)
                            <option value="{{ $bg->id }}" @selected((string) request('business_group_id') === (string) $bg->id)>{{ $bg->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Salesperson</label>
                    <select name="salesperson_id" data-no-search class="{{ $partyFilterControlClass }}">
                        <option value="">All Salespersons</option>
                        @foreach($salespersons ?? [] as $sp)
                            <option value="{{ $sp->id }}" @selected((string) request('salesperson_id') === (string) $sp->id)>{{ $sp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
                    <select name="status" data-no-search class="{{ $partyFilterControlClass }}">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                        <option value="frozen" @selected(request('status') === 'frozen' || request('credit_status') === 'frozen')>Frozen</option>
                    </select>
                </div>

                <div
                    class="relative min-w-0"
                    x-data="{
                        open: false,
                        selectedCount: {{ $selectedTagIds->count() }},
                        panelStyle: '',
                        toggle() {
                            this.open = !this.open;
                            if (!this.open) return;
                            this.$nextTick(() => {
                                const btn = this.$refs.tagBtn;
                                if (!btn) return;
                                const r = btn.getBoundingClientRect();
                                this.panelStyle = `top:${Math.round(r.bottom + 4)}px;left:${Math.round(r.left)}px;width:${Math.round(Math.max(r.width, 220))}px;`;
                            });
                        },
                        close() { this.open = false; },
                        syncCount() {
                            const boxes = this.$refs.tagPanel?.querySelectorAll('input[type=checkbox]') || [];
                            this.selectedCount = Array.from(boxes).filter((el) => el.checked).length;
                        }
                    }"
                    @keydown.escape.window="close()"
                    @click.outside="close()"
                >
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Tags</label>
                    <button
                        type="button"
                        x-ref="tagBtn"
                        @click.stop="toggle()"
                        class="{{ $partyFilterControlClass }} inline-flex items-center justify-between gap-2 text-left"
                    >
                        <span class="truncate" x-text="selectedCount > 0 ? (selectedCount + ' selected') : 'All Tags'">
                            @if($selectedTagIds->isEmpty())
                                All Tags
                            @else
                                {{ $selectedTagIds->count() }} selected
                            @endif
                        </span>
                        <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                    </button>
                    <div
                        x-ref="tagPanel"
                        x-show="open"
                        x-cloak
                        x-transition
                        @click.stop
                        :style="panelStyle"
                        class="fixed z-[200] max-h-56 overflow-y-auto rounded-xl border border-slate-200 bg-white p-2 shadow-xl"
                    >
                        @forelse($customerTypes ?? [] as $ct)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-xs text-slate-700 hover:bg-slate-50">
                                <input
                                    type="checkbox"
                                    name="customer_type_ids[]"
                                    value="{{ $ct->id }}"
                                    @checked($selectedTagIds->contains((string) $ct->id))
                                    @change="syncCount()"
                                    class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                >
                                <span>{{ $ct->name }}</span>
                            </label>
                        @empty
                            <p class="px-2 py-1.5 text-xs text-slate-400">No tags</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </form>

        @if(!empty($selectedPartyId) && $selectedParty)
            <div class="mb-4 rounded-xl border border-indigo-200 bg-indigo-50/80 px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-center gap-2.5 text-xs text-indigo-950">
                    <span class="inline-flex items-center justify-center h-6 w-6 rounded-full bg-indigo-600 text-white font-bold text-[11px]">
                        ✓
                    </span>
                    <div>
                        <span class="text-indigo-600 font-medium">Filtering by Party:</span>
                        <strong class="font-semibold text-indigo-900 ml-1">{{ $selectedParty->name }}</strong>
                        <span class="ml-1.5 font-mono text-[11px] bg-indigo-100 text-indigo-800 px-1.5 py-0.5 rounded border border-indigo-200">{{ $selectedParty->code }}</span>
                        @if($selectedParty->phone)
                            <span class="text-slate-500 ml-1.5">· {{ $selectedParty->phone }}</span>
                        @endif
                        @if($selectedParty->area?->name)
                            <span class="text-slate-500 ml-1.5">· {{ $selectedParty->area->name }}</span>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a
                        href="{{ route('masters.customers.show', $selectedParty) }}"
                        class="inline-flex items-center gap-1 rounded-lg border border-indigo-300 bg-white px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-50 transition shadow-2xs"
                    >
                        View Details &rarr;
                    </a>
                    <a
                        href="{{ route('masters.customers.index') }}"
                        class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 transition shadow-2xs"
                        title="Remove party filter and show all parties"
                    >
                        <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <span>Clear Party Filter</span>
                    </a>
                </div>
            </div>
        @endif

        <div
            x-show="selectedIds.length > 0"
            x-cloak
            class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5"
        >
            <div class="text-xs font-semibold text-indigo-900">
                <span x-text="selectedIds.length"></span> party(ies) selected
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="openAssignTags()"
                    class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500"
                >
                    Assign Tags
                </button>
                <button
                    type="button"
                    @click="promptBulkDelete()"
                    class="inline-flex items-center rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-rose-500"
                >
                    Delete
                </button>
                <button
                    type="button"
                    @click="clearSelection()"
                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                >
                    Clear
                </button>
            </div>
        </div>

        <x-ui.table>
            <x-slot name="head">
                <tr>
                    <th class="px-4 py-3 w-10">
                        <input
                            type="checkbox"
                            class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            :checked="allVisibleSelected()"
                            @change="toggleSelectAll($event.target.checked)"
                            title="Select all on this page"
                        >
                    </th>
                    <x-ui.sortable-th column="name" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                        Party Name
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="party_type" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                        Party Type
                    </x-ui.sortable-th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Tags</th>
                    <x-ui.sortable-th column="phone" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                        Phone
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="gstin" :current-sort="$sort ?? request('sort', 'name')" :current-direction="$direction ?? request('direction', 'asc')">
                        GSTIN
                    </x-ui.sortable-th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Area</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Opening Balance</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Actions</th>
                </tr>
            </x-slot>
            @forelse($items as $item)
                <tr class="hover:bg-slate-50/75 transition-colors" data-party-row="{{ $item->id }}">
                    <td class="px-4 py-4">
                        <input
                            type="checkbox"
                            class="party-select h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            value="{{ $item->id }}"
                            :checked="selectedIds.includes(String({{ $item->id }}))"
                            @change="toggleParty(String({{ $item->id }}), $event.target.checked)"
                        >
                    </td>
                    <td class="px-6 py-4 text-sm font-medium text-slate-900">
                        <a href="{{ route('masters.customers.edit', $item) }}" class="text-indigo-600 hover:text-indigo-800 hover:underline">
                            {{ $item->name }}
                        </a>
                        @if($item->businessGroup)
                            <div class="text-[11px] text-purple-700 font-normal flex items-center gap-1 mt-0.5" title="Business Group">
                                <span class="font-emoji">{{ $item->businessGroup->logo_emoji ?: '🏢' }}</span>
                                <span class="truncate max-w-[200px]">{{ $item->businessGroup->name }}</span>
                            </div>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                            {{ $item->party_type_key === 'sundry_creditors' ? 'bg-amber-100 text-amber-800' : ($item->party_type_key === 'both' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800') }}">
                            {{ $item->party_type_label }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-600">
                        @php
                            $tagNames = $item->relationLoaded('customerTypes') && $item->customerTypes->isNotEmpty()
                                ? $item->customerTypes->pluck('name')->filter()->values()
                                : collect(array_filter([$item->customerType?->name]));
                        @endphp
                        @if($tagNames->isNotEmpty())
                            <div class="flex flex-wrap gap-1">
                                @foreach($tagNames as $tagName)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-700">{{ $tagName }}</span>
                                @endforeach
                            </div>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm text-slate-600">{{ $item->phone ?: '—' }}</td>
                    <td class="px-6 py-4 text-sm font-mono text-slate-600">{{ $item->gstin ?: '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-600">{{ $item->area?->name ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm font-mono text-right whitespace-nowrap">
                        @if((float) ($item->opening_balance ?? 0) > 0)
                            <span class="font-semibold text-slate-900">₹{{ number_format((float) $item->opening_balance, 2) }}</span>
                            <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold {{ $item->openingBalanceIndicator() === 'Cr' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">
                                {{ $item->openingBalanceIndicator() }}
                            </span>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1.5">
                            <a href="{{ route('masters.customers.show', $item) }}"
                               data-view-party="{{ $item->id }}"
                               class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:text-indigo-600 hover:bg-slate-100 transition border border-transparent hover:border-slate-200"
                               title="View Party Details">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>View</span>
                            </a>
                            <a href="{{ route('masters.customers.edit', $item) }}"
                               data-edit-party="{{ $item->id }}"
                               class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:text-indigo-600 hover:bg-slate-100 transition border border-transparent hover:border-slate-200"
                               title="Edit Party">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                <span>Edit</span>
                            </a>
                            <button type="button"
                                    @click="promptDelete('{{ $item->id }}', '{{ addslashes($item->name) }}')"
                                    data-delete-customer="{{ $item->id }}"
                                    data-delete-party="{{ $item->id }}"
                                    class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-red-600 hover:text-red-700 hover:bg-red-50 transition border border-transparent hover:border-red-200"
                                    title="Delete Party">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <span>Delete</span>
                            </button>
                            <form id="delete-form-{{ $item->id }}" method="POST" action="{{ route('masters.customers.destroy', $item) }}" class="hidden">
                                @csrf
                                @method('DELETE')
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="p-0">
                        <x-ui.empty-state
                            title="No matching parties found"
                            description="Try clearing search or filters to see more results."
                            class="border-0 rounded-none py-10"
                        >
                            <x-slot name="action">
                                <a href="{{ route('masters.customers.index') }}" data-reset-filters class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                                    Reset Filters
                                </a>
                            </x-slot>
                        </x-ui.empty-state>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
        @if($items->hasPages())
            <div class="mt-4">{{ $items->links() }}</div>
        @endif
    </x-ui.card>

    <!-- Assign Tags Modal -->
    <div x-show="showAssignTagsModal"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="closeAssignTags()">
        <div class="flex min-h-screen items-center justify-center px-4 py-8">
            <div class="fixed inset-0 bg-slate-900/60" @click="closeAssignTags()"></div>
            <div class="relative w-full max-w-md rounded-2xl border border-slate-100 bg-white p-5 shadow-2xl" @click.stop>
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">Assign Tags</h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Apply tags to <span class="font-semibold text-slate-700" x-text="selectedIds.length"></span> selected party(ies).
                        </p>
                    </div>
                    <button type="button" class="text-slate-400 hover:text-slate-600" @click="closeAssignTags()">Close</button>
                </div>

                <div class="mt-4 space-y-3">
                    <div class="space-y-1.5">
                        <p class="text-xs font-semibold text-slate-700">Tags</p>
                        <div class="max-h-48 space-y-1 overflow-y-auto rounded-xl border border-slate-200 p-2">
                            @forelse($customerTypes ?? [] as $ct)
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-xs text-slate-700 hover:bg-slate-50">
                                    <input
                                        type="checkbox"
                                        value="{{ $ct->id }}"
                                        x-model="assignTagIds"
                                        class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                    >
                                    <span>{{ $ct->name }}</span>
                                </label>
                            @empty
                                <p class="px-2 py-1.5 text-xs text-slate-400">No tags available.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <p class="text-xs font-semibold text-slate-700">Mode</p>
                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input type="radio" value="add" x-model="assignMode" class="border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            Add to existing tags
                        </label>
                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input type="radio" value="replace" x-model="assignMode" class="border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            Replace all tags
                        </label>
                    </div>

                    <p x-show="assignError" x-cloak class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700" x-text="assignError"></p>
                </div>

                <div class="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" @click="closeAssignTags()" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button
                        type="button"
                        @click="submitAssignTags()"
                        :disabled="assignSaving || assignTagIds.length === 0"
                        class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span x-text="assignSaving ? 'Saving...' : 'Assign Tags'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div x-show="showDeleteModal"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-title" role="dialog" aria-modal="true"
         @keydown.escape.window="cancelDelete()">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Backdrop -->
            <div x-show="showDeleteModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                 aria-hidden="true"
                 @click="cancelDelete()"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="showDeleteModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-100">
                <div class="bg-white px-6 pt-6 pb-4">
                    <div class="sm:flex sm:items-start gap-4">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                            <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:text-left flex-1">
                            <h3 class="text-base font-semibold leading-6 text-slate-900" id="modal-title" x-text="bulkDeleteMode ? 'Delete Selected Parties' : 'Delete Party'"></h3>
                            <div class="mt-2 space-y-3">
                                <p class="text-xs text-slate-500" x-show="!bulkDeleteMode">Are you sure you want to delete this party? If related records (orders, purchases, invoices, or financial records) exist, it will be safely archived to preserve historical data.</p>
                                <p class="text-xs text-slate-500" x-show="bulkDeleteMode" x-cloak>
                                    Delete <span class="font-semibold text-slate-800" x-text="selectedIds.length"></span> selected party(ies)? Parties with history will be archived instead of permanently deleted.
                                </p>

                                <div class="bg-slate-50 rounded-xl p-3 border border-slate-100 space-y-1.5 text-xs text-left" x-show="!bulkDeleteMode">
                                    <div class="flex justify-between items-center text-slate-600">
                                        <span class="font-medium">Party Name:</span>
                                        <span class="font-semibold text-slate-900" x-text="deletingPartyName"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 px-6 py-3.5 flex flex-row-reverse gap-2.5 border-t border-slate-100">
                    <button type="button"
                            @click="bulkDeleteMode ? executeBulkDelete() : executeDelete()"
                            :disabled="isDeleting"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-red-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!isDeleting">Confirm Delete</span>
                        <span x-show="isDeleting" class="inline-flex items-center gap-1.5">
                            <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Deleting...
                        </span>
                    </button>
                    <button type="button"
                            @click="cancelDelete()"
                            :disabled="isDeleting"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                        Cancel
                    </button>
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
function partyIndex() {
    return {
        filtersExpanded: {{ $partyFiltersActive ? 'true' : 'false' }},
        selectedIds: [],
        showAssignTagsModal: false,
        assignTagIds: [],
        assignMode: 'add',
        assignSaving: false,
        assignError: '',
        showDeleteModal: false,
        bulkDeleteMode: false,
        isDeleting: false,
        deletingPartyId: null,
        deletingPartyName: '',
        notification: {
            show: false,
            type: 'success',
            message: '',
        },

        toggleParty(id, checked) {
            const value = String(id);
            if (checked) {
                if (!this.selectedIds.includes(value)) this.selectedIds.push(value);
            } else {
                this.selectedIds = this.selectedIds.filter((row) => row !== value);
            }
        },

        visiblePartyIds() {
            return Array.from(document.querySelectorAll('#listing-container [data-party-row]'))
                .map((row) => String(row.getAttribute('data-party-row')))
                .filter(Boolean);
        },

        allVisibleSelected() {
            const ids = this.visiblePartyIds();
            return ids.length > 0 && ids.every((id) => this.selectedIds.includes(id));
        },

        toggleSelectAll(checked) {
            const ids = this.visiblePartyIds();
            if (checked) {
                ids.forEach((id) => {
                    if (!this.selectedIds.includes(id)) this.selectedIds.push(id);
                });
            } else {
                this.selectedIds = this.selectedIds.filter((id) => !ids.includes(id));
            }
        },

        clearSelection() {
            this.selectedIds = [];
        },

        openAssignTags() {
            if (this.selectedIds.length === 0) return;
            this.assignTagIds = [];
            this.assignMode = 'add';
            this.assignError = '';
            this.showAssignTagsModal = true;
        },

        closeAssignTags() {
            if (this.assignSaving) return;
            this.showAssignTagsModal = false;
            this.assignError = '';
        },

        async submitAssignTags() {
            if (this.assignSaving) return;
            if (this.selectedIds.length === 0) {
                this.assignError = 'Select at least one party.';
                return;
            }
            if (this.assignTagIds.length === 0) {
                this.assignError = 'Select at least one tag.';
                return;
            }

            this.assignSaving = true;
            this.assignError = '';
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const response = await fetch(@json(route('masters.customers.bulk-assign-tags')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        party_ids: this.selectedIds,
                        customer_type_ids: this.assignTagIds,
                        mode: this.assignMode,
                    }),
                });
                const data = await response.json();
                if (!response.ok || !data.success) {
                    this.assignError = data.message || 'Failed to assign tags.';
                    return;
                }

                this.showAssignTagsModal = false;
                this.clearSelection();
                this.showNotification('success', data.message || 'Tags assigned successfully.');
                await this.refreshList();
            } catch (err) {
                console.error(err);
                this.assignError = 'Network error while assigning tags.';
            } finally {
                this.assignSaving = false;
            }
        },

        promptDelete(id, name) {
            this.bulkDeleteMode = false;
            this.deletingPartyId = id;
            this.deletingPartyName = name;
            this.showDeleteModal = true;
        },

        promptBulkDelete() {
            if (this.selectedIds.length === 0) return;
            this.bulkDeleteMode = true;
            this.deletingPartyId = null;
            this.deletingPartyName = '';
            this.showDeleteModal = true;
        },

        cancelDelete() {
            if (this.isDeleting) return;
            this.showDeleteModal = false;
            this.bulkDeleteMode = false;
            this.deletingPartyId = null;
            this.deletingPartyName = '';
        },

        async executeBulkDelete() {
            if (this.selectedIds.length === 0 || this.isDeleting) return;
            this.isDeleting = true;
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const response = await fetch(@json(route('masters.customers.bulk-destroy')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ party_ids: this.selectedIds }),
                });
                const data = await response.json();
                if (response.ok && data.success) {
                    this.showDeleteModal = false;
                    this.bulkDeleteMode = false;
                    this.clearSelection();
                    this.showNotification('success', data.message || 'Selected parties deleted.');
                    await this.refreshList();
                } else {
                    this.showNotification('error', data.message || 'Failed to delete selected parties.');
                }
            } catch (err) {
                console.error(err);
                this.showNotification('error', 'Network error while deleting parties.');
            } finally {
                this.isDeleting = false;
            }
        },

        async executeDelete() {
            if (!this.deletingPartyId || this.isDeleting) return;
            this.isDeleting = true;

            const url = `{{ url('masters/customers') }}/${this.deletingPartyId}`;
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

                const data = await response.json();

                if (response.ok && data.success) {
                    this.showDeleteModal = false;
                    this.showNotification('success', data.message || 'Party deleted successfully.');

                    const rows = document.querySelectorAll('#listing-container tbody tr:not([data-empty])');
                    const currentUrl = new URL(window.location.href);
                    let currentPage = parseInt(currentUrl.searchParams.get('page') || '1', 10);

                    if (rows.length <= 1 && currentPage > 1) {
                        currentUrl.searchParams.set('page', currentPage - 1);
                        window.history.replaceState(null, '', currentUrl.toString());
                    }

                    await this.refreshList();
                } else {
                    this.showNotification('error', data.message || 'Failed to delete party.');
                }
            } catch (err) {
                console.error(err);
                this.showNotification('error', 'Network error occurred while deleting party.');
            } finally {
                this.isDeleting = false;
            }
        },

        async refreshList() {
            try {
                const res = await fetch(window.location.href, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) {
                    window.location.reload();
                    return;
                }
                const html = await res.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContainer = doc.querySelector('#listing-container');
                const currentContainer = document.querySelector('#listing-container');

                if (newContainer && currentContainer) {
                    const currentTableWrapper = currentContainer.querySelector('.overflow-x-auto');
                    const newTableWrapper = newContainer.querySelector('.overflow-x-auto');
                    if (currentTableWrapper && newTableWrapper) {
                        currentTableWrapper.innerHTML = newTableWrapper.innerHTML;
                        if (window.Alpine && typeof Alpine.initTree === 'function') {
                            Alpine.initTree(currentTableWrapper);
                        }
                    }

                    const currentPagination = currentContainer.querySelector('.mt-4');
                    const newPagination = newContainer.querySelector('.mt-4');
                    if (currentPagination && newPagination) {
                        currentPagination.innerHTML = newPagination.innerHTML;
                    } else if (!currentPagination && newPagination) {
                        currentTableWrapper.insertAdjacentElement('afterend', newPagination);
                    } else if (currentPagination && !newPagination) {
                        currentPagination.remove();
                    }
                } else {
                    window.location.reload();
                }
            } catch (e) {
                console.error('Failed to refresh table dynamic container:', e);
                window.location.reload();
            }
        },

        showNotification(type, message) {
            this.notification.type = type;
            this.notification.message = message;
            this.notification.show = true;
            setTimeout(() => {
                this.notification.show = false;
            }, 4500);
        }
    };
}
</script>
@endpush
@endsection