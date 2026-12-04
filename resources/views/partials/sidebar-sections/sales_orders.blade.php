@if($can('orders.view', 'orders.create', 'orders.edit', 'orders.book', 'orders.manage', 'create orders', 'sales.view', 'invoices.view', 'quotations.view', 'credit-notes.view', 'credit-notes.create', 'tally.view', 'tally.manage', 'warranty_status.view', 'warranty_status.search', 'warranty_status.manage'))
    @php
        $sNum = $num();
        $sectionActive = $is('orders.*', 'quotations.*', 'proforma-invoices.*', 'invoices.*', 'credit-notes.*', 'region-policies.*', 'books.tally.recurring-invoices.*', 'delivery-challans.*', 'sales.warranty-status.*');
        $primaryRoute = $can('orders.view', 'orders.create', 'orders.book', 'orders.manage', 'create orders')
            ? route('orders.index')
            : ($can('quotations.view', 'quotations.create', 'sales.view') ? route('quotations.index') : route('invoices.index'));
    @endphp
    <div
        data-sidebar-section="sales_orders"
        class="sidebar-section-item transition-all rounded-xl"
        @dragover="onDragOver($event)"
        @dragleave="onDragLeave($event)"
        @drop="onDrop($event)"
        x-data="{ open: {{ $sectionActive ? 'true' : 'false' }} }"
    >
        {{-- Expanded Header --}}
        <div x-show="!$root.sidebarCollapsed" class="flex items-center gap-1">
            <span
                x-show="customizing"
                x-cloak
                draggable="true"
                @dragstart="onDragStart($event, 'sales_orders')"
                @dragend="onDragEnd()"
                @click.stop
                @mousedown.stop
                class="cursor-grab active:cursor-grabbing p-1 rounded hover:bg-slate-700/80 text-indigo-400 hover:text-indigo-300 transition"
                title="Drag to reorder section"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </span>
            <div x-show="customizing" x-cloak class="flex items-center gap-0.5" @click.stop @mousedown.stop>
                <button type="button" @click="moveSection('sales_orders', 'up')" class="p-1 rounded hover:bg-slate-700/80 text-slate-400 hover:text-white transition" title="Move Up">
                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" /></svg>
                </button>
                <button type="button" @click="moveSection('sales_orders', 'down')" class="p-1 rounded hover:bg-slate-700/80 text-slate-400 hover:text-white transition" title="Move Down">
                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                </button>
            </div>
            <button
                type="button"
                class="{{ $sectionBtn }} flex-1 group"
                @click="if (!customizing) open = !open"
            >
                <span class="flex items-center gap-2.5 min-w-0">
                    <svg class="sidebar-section-icon shrink-0 text-slate-400 group-hover:text-slate-200 transition" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                    </svg>
                    <span class="truncate">Sales &amp; Orders</span>
                </span>
                <svg class="sidebar-chevron shrink-0 transition-transform text-slate-400" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
            </button>
        </div>

        {{-- Collapsed Icon Link --}}
        <div x-show="$root.sidebarCollapsed" x-cloak class="flex justify-center py-0.5">
            <a
                href="{{ $primaryRoute }}"
                title="Sales &amp; Orders"
                aria-label="Sales &amp; Orders"
                class="flex h-10 w-10 items-center justify-center rounded-xl transition-all duration-150 {{ $sectionActive ? 'bg-indigo-600/90 text-white shadow-lg shadow-indigo-900/30' : 'text-slate-400 hover:bg-slate-800/80 hover:text-white' }}"
            >
                <svg class="sidebar-item-icon shrink-0" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                </svg>
            </a>
        </div>

        {{-- Submenu (Expanded Only) --}}
        <div x-show="open && !$root.sidebarCollapsed" x-cloak class="space-y-0.5">
            @if($can('orders.view', 'orders.create', 'orders.book', 'orders.manage', 'create orders'))
                <a href="{{ route('orders.index') }}" class="{{ $itemClass }} {{ $linkClass(['orders.*']) }}"><span x-show="!$root.sidebarCollapsed" x-cloak>Orders</span></a>
            @endif
            @if($can('quotations.view', 'quotations.create', 'sales.view'))
                <a href="{{ route('quotations.index') }}" class="{{ $itemClass }} {{ $linkClass(['quotations.*']) }}"><span x-show="!$root.sidebarCollapsed" x-cloak>Quotations</span></a>
            @endif
            @if($can('sales.view', 'invoices.view', 'sales.create', 'invoices.create'))
                <a href="{{ route('proforma-invoices.index') }}" class="{{ $itemClass }} {{ $linkClass(['proforma-invoices.*']) }}"><span x-show="!$root.sidebarCollapsed" x-cloak>Proforma Invoices</span></a>
                <a href="{{ route('invoices.index') }}" class="{{ $itemClass }} {{ $linkClass(['invoices.index', 'invoices.show', 'invoices.create']) }}"><span x-show="!$root.sidebarCollapsed" x-cloak>Tax Invoices</span></a>
                <a href="{{ route('delivery-challans.index') }}" class="{{ $itemClass }} {{ $linkClass(['delivery-challans.*']) }}"><span x-show="!$root.sidebarCollapsed" x-cloak>Delivery Challans</span></a>
            @endif
            @if($can('credit-notes.view', 'credit-notes.create', 'sales.view', 'invoices.view', 'payments.manage'))
                <a href="{{ route('credit-notes.index') }}" class="{{ $itemClass }} {{ $linkClass(['credit-notes.*']) }}"><span x-show="!$root.sidebarCollapsed" x-cloak>Credit Notes</span></a>
            @endif
            @if($can('sales.view', 'invoices.view', 'tally.view', 'tally.manage'))
                <a href="{{ route('books.tally.recurring-invoices.index') }}" class="{{ $itemClass }} {{ $linkClass(['books.tally.recurring-invoices.*']) }}"><span x-show="!$root.sidebarCollapsed" x-cloak>Recurring Invoice</span></a>
            @endif
            @if($can('warranty_status.view', 'warranty_status.search', 'warranty_status.manage', 'sales.view', 'invoices.view'))
                <a href="{{ route('sales.warranty-status.index') }}" class="{{ $itemClass }} {{ $linkClass(['sales.warranty-status.*']) }}"><span x-show="!$root.sidebarCollapsed" x-cloak>Warranty Status</span></a>
            @endif
            @if($can('sales.manage', 'quotations.manage', 'masters.manage'))
                <a href="{{ route('region-policies.index') }}" class="{{ $itemClass }} {{ $linkClass(['region-policies.*']) }}"><span x-show="!$root.sidebarCollapsed" x-cloak>Region Policies</span></a>
            @endif
        </div>
    </div>
@endif
