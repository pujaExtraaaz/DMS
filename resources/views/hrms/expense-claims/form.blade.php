@extends('layouts.dms')
@section('title', 'New Expense Claim')

@php
    $employeeCreateUrl = route('hrms.employees.create', [
        'return_to' => 'expense-claims.create',
        'return_url' => route('hrms.expense-claims.create'),
    ]);
    $selectedEmployee = old('employee_id', $selectedEmployeeId ?? '');
    $travelModeOptions = collect($travelModes ?? \App\Domains\Hrms\Models\ExpenseClaim::TRAVEL_MODES)
        ->map(fn ($mode) => ['id' => $mode, 'name' => $mode])
        ->values()
        ->all();
    $customerOptions = collect($customers ?? [])->map(fn ($c) => [
        'id' => (string) $c->id,
        'name' => $c->name,
        'code' => $c->code,
        'phone' => $c->phone,
        'customer_type' => $c->customerType?->name ?? '',
    ])->values()->all();
    $customerTypeOptions = collect($customerTypes ?? [])->pluck('name')->filter()->values()->all();
    $oldVisits = old('visits', []);
@endphp

@section('content')
<div
    x-data="expenseClaimForm({
        isTravel: {{ (string) old('is_travel_related', '0') === '1' ? 'true' : 'false' }},
        customers: @js($customerOptions),
        customerTypes: @js($customerTypeOptions),
        oldVisits: @js($oldVisits)
    })"
    class="space-y-4"
>
    <x-ui.page-header title="New Expense Claim">
        <x-slot name="actions">
            <x-ui.button variant="secondary" :href="route('hrms.expense-claims.index')">Back to Claims</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    @if (!empty($returnedFromEmployee))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            Employee created successfully. Continue filling the expense claim.
        </div>
    @endif

    <x-ui.card>
        <form method="POST" action="{{ route('hrms.expense-claims.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            @if ($errors->any())
                <div class="rounded-lg bg-red-50 p-4 border border-red-200">
                    <h4 class="text-sm font-semibold text-red-800">Please correct the following errors:</h4>
                    <ul class="mt-2 list-disc list-inside text-xs text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Row 1: Employee | Claim Date | Amount --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <div class="mb-1 flex items-center justify-between gap-2">
                        <label for="employee_id" class="block text-sm font-medium text-gray-700">
                            Employee <span class="text-red-500">*</span>
                        </label>
                        <a href="{{ $employeeCreateUrl }}"
                           class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                            + Create Employee
                        </a>
                    </div>
                    <select id="employee_id" name="employee_id" required
                            class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select Employee</option>
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}" @selected((string) $selectedEmployee === (string) $e->id)>
                                {{ $e->name }} ({{ $e->employee_code }})
                            </option>
                        @endforeach
                    </select>
                    @error('employee_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <x-ui.input name="claim_date" label="Claim Date" type="date" :value="old('claim_date', now()->toDateString())" required />
                <x-ui.input name="amount" label="Amount (₹)" type="number" step="0.01" :value="old('amount')" required placeholder="0.00" />
            </div>

            {{-- Row 2: Expense Category --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Expense Type / Category *</label>
                <input type="text" name="claim_type" value="{{ old('claim_type') }}" required
                       placeholder="E.G. Travel, Food, Lodging, Client Meeting, Fuel"
                       class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @error('claim_type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            {{-- Row 3: Travel Related toggle --}}
            <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-800">Travel Related</p>
                    <p class="text-xs text-slate-500 mt-0.5">Turn on if this claim is for travel expenses.</p>
                </div>
                <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5">
                    <button type="button"
                            @click="isTravel = true; ensureVisit()"
                            :class="isTravel ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-50'"
                            class="rounded-md px-3 py-1.5 text-xs font-semibold transition">
                        Yes
                    </button>
                    <button type="button"
                            @click="isTravel = false"
                            :class="!isTravel ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-50'"
                            class="rounded-md px-3 py-1.5 text-xs font-semibold transition">
                        No
                    </button>
                </div>
                <input type="hidden" name="is_travel_related" :value="isTravel ? 1 : 0">
            </div>

            {{-- Row 4: Date of Travel | From–To --}}
            <div x-show="isTravel" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-ui.input name="travel_date" label="Date of Travel" type="date"
                            :value="old('travel_date')"
                            x-bind:required="isTravel" />

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        From – To <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="travel_from_to" value="{{ old('travel_from_to') }}"
                           placeholder="E.G. Delhi To Mumbai"
                           x-bind:required="isTravel"
                           class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('travel_from_to')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Row 5: Travel Mode | Purpose | Attachment --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div x-show="isTravel" x-cloak>
                    <x-ui.searchable-select
                        name="travel_mode"
                        label="Travel Mode"
                        :options="$travelModeOptions"
                        :value="old('travel_mode')"
                        placeholder="Select travel mode"
                        search-placeholder="Search Bus, Train, Air..."
                        :required="false"
                    />
                    @error('travel_mode')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div x-show="isTravel" x-cloak>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Purpose <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="travel_purpose" value="{{ old('travel_purpose') }}"
                           placeholder="E.G. Client Visit, Site Inspection"
                           x-bind:required="isTravel"
                           maxlength="500"
                           class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('travel_purpose')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div :class="isTravel ? '' : 'md:col-span-3'">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Attach Receipt / Bill</label>
                    <input type="file" name="receipt_file" accept=".pdf,.jpg,.jpeg,.png"
                           class="block w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    <p class="mt-1 text-[11px] text-slate-500">PDF, JPG, PNG up to 10MB</p>
                </div>
            </div>

            {{-- Customer visits (optional, multiple) --}}
            <div x-show="isTravel" x-cloak class="space-y-3 rounded-xl border border-indigo-100 bg-indigo-50/30 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800">Customer Visits <span class="font-normal text-slate-500">(optional)</span></h3>
                        <p class="text-xs text-slate-500 mt-0.5">Add one or more outlets visited on this travel (e.g. Gadget Store, AV World).</p>
                    </div>
                    <button type="button" @click="addVisit()"
                            class="inline-flex items-center rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 border border-indigo-100">
                        + Add Visit
                    </button>
                </div>

                <template x-for="(visit, index) in visits" :key="visit._key">
                    <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-3 shadow-sm">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Visit <span x-text="index + 1"></span>
                            </p>
                            <button type="button" @click="removeVisit(index)"
                                    class="text-xs font-semibold text-rose-600 hover:text-rose-800"
                                    x-show="visits.length > 1">
                                Remove
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            {{-- Outlet / Customer searchable --}}
                            <div class="relative lg:col-span-1">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Outlet / Customer Name</label>
                                <input type="hidden" :name="`visits[${index}][customer_id]`" :value="visit.customer_id">
                                <input type="text"
                                       :name="`visits[${index}][outlet_name]`"
                                       x-model="visit.outlet_name"
                                       @focus="visit.open = true"
                                       @input="visit.open = true; visit.customer_id = ''"
                                       @click.outside="visit.open = false"
                                       placeholder="Search or type outlet name..."
                                       class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <div x-show="visit.open && filteredCustomers(visit).length"
                                     class="absolute z-40 mt-1 max-h-48 w-full overflow-auto rounded-lg border border-slate-200 bg-white shadow-lg">
                                    <template x-for="c in filteredCustomers(visit)" :key="c.id">
                                        <button type="button"
                                                class="block w-full px-3 py-2 text-left text-xs hover:bg-indigo-50"
                                                @click="selectCustomer(visit, c)">
                                            <span class="font-medium text-slate-800" x-text="c.name"></span>
                                            <span class="block text-[10px] text-slate-400" x-text="(c.code || '') + (c.customer_type ? ' · ' + c.customer_type : '')"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Customer Type</label>
                                <input type="text" list="expense-customer-types"
                                       :name="`visits[${index}][customer_type]`"
                                       x-model="visit.customer_type"
                                       placeholder="Dealer, Retailer..."
                                       class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Contact Person</label>
                                <input type="text"
                                       :name="`visits[${index}][contact_person]`"
                                       x-model="visit.contact_person"
                                       placeholder="Contact name"
                                       class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Mobile Number</label>
                                <input type="text"
                                       :name="`visits[${index}][mobile]`"
                                       x-model="visit.mobile"
                                       placeholder="10-digit mobile"
                                       class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Visit In-Time</label>
                                <input type="time"
                                       :name="`visits[${index}][visit_in_time]`"
                                       x-model="visit.visit_in_time"
                                       class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Visit Out-Time</label>
                                <input type="time"
                                       :name="`visits[${index}][visit_out_time]`"
                                       x-model="visit.visit_out_time"
                                       class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Visit Purpose</label>
                                <input type="text"
                                       :name="`visits[${index}][visit_purpose]`"
                                       x-model="visit.visit_purpose"
                                       placeholder="Demo, collection, follow-up..."
                                       class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Remarks</label>
                                <input type="text"
                                       :name="`visits[${index}][remarks]`"
                                       x-model="visit.remarks"
                                       placeholder="Optional notes"
                                       class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Next Follow-up Date</label>
                                <input type="date"
                                       :name="`visits[${index}][next_follow_up_date]`"
                                       x-model="visit.next_follow_up_date"
                                       class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Visit Photo <span class="text-slate-400 font-normal">(optional)</span></label>
                                <input type="file"
                                       :name="`visits[${index}][photo]`"
                                       accept=".jpg,.jpeg,.png,.webp"
                                       class="block w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <datalist id="expense-customer-types">
                @foreach($customerTypeOptions as $typeName)
                    <option value="{{ $typeName }}"></option>
                @endforeach
            </datalist>

            {{-- Description --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description / Purpose</label>
                <textarea name="description" rows="3"
                          class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                          placeholder="Details Of The Incurred Expense...">{{ old('description') }}</textarea>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-ui.button type="submit" variant="primary">Submit Expense Claim</x-ui.button>
                <x-ui.button variant="secondary" :href="route('hrms.expense-claims.index')">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection

@push('scripts')
<script>
function expenseClaimForm({ isTravel, customers, customerTypes, oldVisits }) {
    const blankVisit = () => ({
        _key: 'v_' + Math.random().toString(36).slice(2, 9),
        customer_id: '',
        outlet_name: '',
        customer_type: '',
        contact_person: '',
        mobile: '',
        visit_in_time: '',
        visit_out_time: '',
        visit_purpose: '',
        remarks: '',
        next_follow_up_date: '',
        open: false,
    });

    const mappedOld = (Array.isArray(oldVisits) ? oldVisits : []).map((v) => ({
        ...blankVisit(),
        customer_id: v.customer_id ? String(v.customer_id) : '',
        outlet_name: v.outlet_name || '',
        customer_type: v.customer_type || '',
        contact_person: v.contact_person || '',
        mobile: v.mobile || '',
        visit_in_time: v.visit_in_time || '',
        visit_out_time: v.visit_out_time || '',
        visit_purpose: v.visit_purpose || '',
        remarks: v.remarks || '',
        next_follow_up_date: v.next_follow_up_date || '',
    }));

    return {
        isTravel: !!isTravel,
        customers: customers || [],
        customerTypes: customerTypes || [],
        visits: mappedOld.length ? mappedOld : [blankVisit()],

        ensureVisit() {
            if (!this.visits.length) this.visits = [blankVisit()];
        },
        addVisit() {
            this.visits.push(blankVisit());
        },
        removeVisit(index) {
            if (this.visits.length <= 1) {
                this.visits = [blankVisit()];
                return;
            }
            this.visits.splice(index, 1);
        },
        filteredCustomers(visit) {
            const q = (visit.outlet_name || '').toLowerCase().trim();
            const list = this.customers || [];
            if (!q) return list.slice(0, 40);
            return list.filter((c) => {
                return (c.name && c.name.toLowerCase().includes(q))
                    || (c.code && String(c.code).toLowerCase().includes(q));
            }).slice(0, 40);
        },
        selectCustomer(visit, customer) {
            visit.customer_id = String(customer.id);
            visit.outlet_name = customer.name || '';
            visit.customer_type = customer.customer_type || visit.customer_type || '';
            if (!visit.mobile && customer.phone) visit.mobile = customer.phone;
            visit.open = false;
        },
    };
}
</script>
@endpush
