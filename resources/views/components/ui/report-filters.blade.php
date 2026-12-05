@props([
    'dateFrom' => null,
    'dateTo' => null,
    'asOf' => null,
    'dateFromLabel' => 'From',
    'dateToLabel' => 'To',
    'showDates' => true,
    'showAsOf' => false,
    'searchPlaceholder' => 'Search',
    'searchValue' => null,
    'resetUrl' => null,
    'submitLabel' => 'Apply',
    'showParty' => false,
    'showSupplier' => false,
    'showSalesperson' => false,
    'showUnassignedSalesperson' => false,
    'showStatus' => false,
    'statuses' => [],
    'showBranch' => false,
    'showBrand' => false,
    'showCategory' => false,
    'showProduct' => false,
    'showWarehouse' => false,
    'showFulfilment' => false,
    'showBackOrder' => false,
    'showLowStock' => false,
    'showIncludeArchived' => false,
    'partyRequired' => false,
    'filtersOpen' => null,
    'customers' => null,
    'suppliers' => null,
    'salespeople' => null,
    'branches' => null,
    'brands' => null,
    'categories' => null,
    'products' => null,
    'warehouses' => null,
])

@php
    $searchValue = (string) ($searchValue ?? request('search', ''));
    $resetUrl = $resetUrl ?: url()->current();
    $customers = collect($customers ?? []);
    $suppliers = collect($suppliers ?? []);
    $salespeople = collect($salespeople ?? []);
    $branches = collect($branches ?? []);
    $brands = collect($brands ?? []);
    $categories = collect($categories ?? []);
    $products = collect($products ?? []);
    $warehouses = collect($warehouses ?? []);

    $filterControlClass = 'box-border h-9 w-full min-w-[140px] rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';

    $activeKeys = array_filter([
        'search',
        $showParty ? 'customer_id' : null,
        $showSupplier ? 'supplier_id' : null,
        $showSalesperson ? 'salesperson_id' : null,
        $showStatus ? 'status' : null,
        $showBranch ? 'branch_id' : null,
        $showBrand ? 'brand_id' : null,
        $showCategory ? 'category_id' : null,
        $showProduct ? 'product_id' : null,
        $showWarehouse ? 'warehouse_id' : null,
        $showFulfilment ? 'fulfilment_mode' : null,
        $showBackOrder ? 'back_order_only' : null,
        $showLowStock ? 'low_only' : null,
        $showIncludeArchived ? 'include_archived' : null,
        $showAsOf ? 'as_of' : null,
        $showDates ? 'date_from' : null,
        $showDates ? 'date_to' : null,
        'doc_type',
    ]);
    $filtersActive = request()->anyFilled($activeKeys)
        || ($showBackOrder && request()->boolean('back_order_only'))
        || ($showLowStock && request()->boolean('low_only'))
        || ($showIncludeArchived && request()->boolean('include_archived'));

    $hasSlotContent = isset($slot) && ! $slot->isEmpty();
    $hasExpandableFilters = $showDates || $showAsOf || $showParty || $showSupplier || $showSalesperson
        || $showStatus || $showBranch || $showBrand || $showCategory || $showProduct || $showWarehouse
        || $showFulfilment || $showBackOrder || $showLowStock || $showIncludeArchived
        || $hasSlotContent;

    $filtersExpanded = $filtersOpen ?? $filtersActive;
@endphp

<div
    {{ $attributes->merge(['class' => 'report-filters mb-5']) }}
    x-data="dmsReportFilters({ search: @js($searchValue), filtersExpanded: {{ $filtersExpanded ? 'true' : 'false' }} })"
>
    <form method="GET" class="rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5">
        @foreach(['sort', 'direction', 'type', 'balance'] as $preserve)
            @if(request()->filled($preserve))
                <input type="hidden" name="{{ $preserve }}" value="{{ request($preserve) }}">
            @endif
        @endforeach
        @isset($prepend)
            {{ $prepend }}
        @endisset

        <div class="flex flex-row flex-nowrap items-center gap-2 sm:gap-3">
            <div class="relative min-w-0 flex-1">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input
                    type="search"
                    name="search"
                    x-model="search"
                    @input="liveFilter()"
                    @keydown.enter="$el.form.requestSubmit()"
                    placeholder="{{ \App\Support\TitleCase::format($searchPlaceholder) }}"
                    autocomplete="off"
                    class="w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-10 text-xs text-slate-800 placeholder-slate-400 shadow-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                />
                <button
                    type="button"
                    x-show="search.length"
                    x-cloak
                    @click="clearSearch()"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
                    title="Clear search"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($hasExpandableFilters)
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
                @endif

                <button
                    type="submit"
                    class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 whitespace-nowrap"
                >
                    <svg class="h-3.5 w-3.5 shrink-0 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>{{ $submitLabel }}</span>
                </button>

                @if($filtersActive)
                    <a
                        href="{{ $resetUrl }}"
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

        @if($hasExpandableFilters)
            <div
                x-show="filtersExpanded"
                x-cloak
                class="mt-3 flex flex-nowrap items-end gap-2.5 overflow-x-auto border-t border-slate-200/60 pt-3 pb-1"
            >
                @if($showAsOf)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">As of</label>
                        <input type="date" name="as_of" value="{{ $asOf }}" class="{{ $filterControlClass }}">
                    </div>
                @elseif($showDates)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ $dateFromLabel }}</label>
                        <input type="date" name="date_from" value="{{ $dateFrom }}" class="{{ $filterControlClass }}">
                    </div>
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ $dateToLabel }}</label>
                        <input type="date" name="date_to" value="{{ $dateTo }}" class="{{ $filterControlClass }}">
                    </div>
                @endif

                @if($showParty)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Party</label>
                        <select name="customer_id" @if($partyRequired) required @endif class="{{ $filterControlClass }}">
                            <option value="">All Parties</option>
                            @foreach($customers as $c)
                                @php
                                    $cid = is_array($c) ? ($c['id'] ?? '') : ($c->id ?? '');
                                    $cname = is_array($c) ? ($c['name'] ?? '') : ($c->name ?? '');
                                @endphp
                                <option value="{{ $cid }}" @selected((string) request('customer_id') === (string) $cid)>{{ $cname }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($showSupplier)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Supplier</label>
                        <select name="supplier_id" class="{{ $filterControlClass }}">
                            <option value="">All Suppliers</option>
                            @foreach($suppliers as $s)
                                @php
                                    $sid = is_array($s) ? ($s['id'] ?? '') : ($s->id ?? '');
                                    $sname = is_array($s) ? ($s['name'] ?? '') : ($s->name ?? '');
                                @endphp
                                <option value="{{ $sid }}" @selected((string) request('supplier_id') === (string) $sid)>{{ $sname }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($showSalesperson)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Salesperson</label>
                        <select name="salesperson_id" data-no-search class="{{ $filterControlClass }}">
                            <option value="">All Salespersons</option>
                            @if($showUnassignedSalesperson)
                                <option value="unassigned" @selected(request('salesperson_id') === 'unassigned')>Unassigned</option>
                            @endif
                            @foreach($salespeople as $sp)
                                @php
                                    $spid = is_array($sp) ? ($sp['id'] ?? '') : ($sp->id ?? '');
                                    $spname = is_array($sp) ? ($sp['name'] ?? '') : ($sp->name ?? '');
                                @endphp
                                <option value="{{ $spid }}" @selected((string) request('salesperson_id') === (string) $spid)>{{ $spname }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($showStatus)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
                        <select name="status" data-no-search class="{{ $filterControlClass }}">
                            <option value="">All Statuses</option>
                            @foreach($statuses as $st)
                                <option value="{{ $st }}" @selected(request('status') === (string) $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($showBranch)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Branch</label>
                        <select name="branch_id" data-no-search class="{{ $filterControlClass }}">
                            <option value="">All Branches</option>
                            @foreach($branches as $b)
                                @php
                                    $bid = is_array($b) ? ($b['id'] ?? '') : ($b->id ?? '');
                                    $bname = is_array($b) ? ($b['name'] ?? '') : ($b->name ?? '');
                                @endphp
                                <option value="{{ $bid }}" @selected((string) request('branch_id') === (string) $bid)>{{ $bname }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($showBrand)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Brand</label>
                        <select name="brand_id" class="{{ $filterControlClass }}">
                            <option value="">All Brands</option>
                            @foreach($brands as $b)
                                @php
                                    $bid = is_array($b) ? ($b['id'] ?? '') : ($b->id ?? '');
                                    $bname = is_array($b) ? ($b['name'] ?? '') : ($b->name ?? '');
                                @endphp
                                <option value="{{ $bid }}" @selected((string) request('brand_id') === (string) $bid)>{{ $bname }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($showCategory)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Category</label>
                        <select name="category_id" class="{{ $filterControlClass }}">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                @php
                                    $cid = is_array($cat) ? ($cat['id'] ?? '') : ($cat->id ?? '');
                                    $cname = is_array($cat) ? ($cat['name'] ?? '') : ($cat->name ?? '');
                                @endphp
                                <option value="{{ $cid }}" @selected((string) request('category_id') === (string) $cid)>{{ $cname }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($showProduct)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Item</label>
                        <select name="product_id" class="{{ $filterControlClass }}">
                            <option value="">All Items</option>
                            @foreach($products as $p)
                                @php
                                    $pid = is_array($p) ? ($p['id'] ?? '') : ($p->id ?? '');
                                    $pname = is_array($p) ? ($p['name'] ?? '') : ($p->name ?? '');
                                    $pcode = is_array($p) ? ($p['code'] ?? $p['sku'] ?? null) : ($p->sku ?? $p->barcode ?? null);
                                @endphp
                                <option value="{{ $pid }}" @selected((string) request('product_id') === (string) $pid)>
                                    {{ $pname }}{{ $pcode ? ' ('.$pcode.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($showWarehouse)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Warehouse</label>
                        <select name="warehouse_id" data-no-search class="{{ $filterControlClass }}">
                            <option value="">All Warehouses</option>
                            @foreach($warehouses as $w)
                                @php
                                    $wid = is_array($w) ? ($w['id'] ?? '') : ($w->id ?? '');
                                    $wname = is_array($w) ? ($w['name'] ?? '') : ($w->name ?? '');
                                @endphp
                                <option value="{{ $wid }}" @selected((string) request('warehouse_id') === (string) $wid)>{{ $wname }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($showFulfilment)
                    <div class="min-w-[140px] shrink-0">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Fulfilment</label>
                        <select name="fulfilment_mode" data-no-search class="{{ $filterControlClass }}">
                            <option value="">All Modes</option>
                            <option value="warehouse" @selected(request('fulfilment_mode') === 'warehouse')>Warehouse</option>
                            <option value="van" @selected(request('fulfilment_mode') === 'van')>Van</option>
                        </select>
                    </div>
                @endif

                @if($showBackOrder)
                    <div class="min-w-0 flex items-end">
                        <label class="flex h-9 w-full cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 shadow-xs">
                            <input type="checkbox" name="back_order_only" value="1" @checked(request()->boolean('back_order_only')) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            Back-order only
                        </label>
                    </div>
                @endif

                @if($showLowStock)
                    <div class="min-w-0 flex items-end">
                        <label class="flex h-9 w-full cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 shadow-xs">
                            <input type="checkbox" name="low_only" value="1" @checked(request()->boolean('low_only')) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            Low stock only
                        </label>
                    </div>
                @endif

                @if($showIncludeArchived)
                    <div class="min-w-0 flex items-end">
                        <label class="flex h-9 w-full cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 shadow-xs">
                            <input type="checkbox" name="include_archived" value="1" @checked(request()->boolean('include_archived')) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            Include archived
                        </label>
                    </div>
                @endif

                {{ $slot }}
            </div>
        @endif
    </form>
</div>

@once
@push('scripts')
<script>
function dmsReportFilters(config) {
    return {
        search: config.search || '',
        filtersExpanded: !!config.filtersExpanded,
        init() { this.$nextTick(() => this.liveFilter()); },
        clearSearch() {
            this.search = '';
            this.liveFilter();
            const input = this.$el.querySelector('input[name="search"]');
            if (input) input.value = '';
        },
        liveFilter() {
            const q = (this.search || '').trim().toLowerCase();
            const tokens = q.split(/\s+/).filter(Boolean);
            document.querySelectorAll('[data-report-table] tbody tr').forEach((row) => {
                if (row.querySelector('[data-report-empty]') || row.hasAttribute('data-report-empty')) return;
                const hay = (row.getAttribute('data-search') || row.textContent || '').toLowerCase().replace(/\s+/g, ' ');
                const show = tokens.length === 0 || tokens.every((t) => hay.includes(t) || this.initialsMatch(hay, t));
                row.style.display = show ? '' : 'none';
            });
        },
        initialsMatch(hay, token) {
            const words = hay.split(/[^a-z0-9]+/).filter(Boolean);
            const initials = words.map((w) => w.charAt(0)).join('');
            if (initials.startsWith(token)) return true;
            for (let i = 0; i < words.length; i++) {
                let built = '';
                for (let j = i; j < words.length && built.length < token.length; j++) built += words[j].charAt(0);
                if (built.startsWith(token)) return true;
            }
            return words.some((w) => w.startsWith(token));
        }
    };
}
</script>
@endpush
@endonce
