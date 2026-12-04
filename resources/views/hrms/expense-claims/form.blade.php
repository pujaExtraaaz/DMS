@extends('layouts.dms')
@section('title', 'New Expense Claim')

@php
    $employeeCreateUrl = route('hrms.employees.create', [
        'return_to' => 'expense-claims.create',
        'return_url' => route('hrms.expense-claims.create'),
    ]);
    $selectedEmployee = old('employee_id', $selectedEmployeeId ?? '');
    $expenseType = old('expense_type', 'employee');
    $travelModeOptions = collect($travelModes ?? \App\Domains\Hrms\Models\ExpenseClaim::TRAVEL_MODES)
        ->map(fn ($mode) => ['id' => $mode, 'name' => $mode])
        ->values()
        ->all();
    $categoryOptions = collect($expenseCategories ?? \App\Domains\Hrms\Models\ExpenseClaim::EXPENSE_CATEGORIES)
        ->map(fn ($c) => ['id' => $c, 'name' => $c])
        ->values()
        ->all();
@endphp

@section('content')
<div
    x-data="expenseClaimForm({
        expenseType: @js($expenseType === 'company' ? 'company' : 'employee'),
        isTravel: {{ (string) old('is_travel_related', '0') === '1' ? 'true' : 'false' }},
        amount: @js(old('amount', '')),
        distanceKm: @js(old('distance_km', '')),
        petrolCostPerKm: @js(old('petrol_cost_per_km', ''))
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
        <form method="POST" action="{{ route('hrms.expense-claims.store') }}" enctype="multipart/form-data" class="space-y-5">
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

            {{-- 1. Expense Type --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Expense Type <span class="text-red-500">*</span>
                </label>
                <input type="hidden" name="expense_type" :value="expenseType">
                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
                    <button type="button"
                            @click="expenseType = 'employee'"
                            :class="expenseType === 'employee' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-white'"
                            class="rounded-lg px-4 py-2 text-sm font-semibold transition">
                        Employee
                    </button>
                    <button type="button"
                            @click="expenseType = 'company'"
                            :class="expenseType === 'company' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-white'"
                            class="rounded-lg px-4 py-2 text-sm font-semibold transition">
                        Company
                    </button>
                </div>
                <p class="mt-1.5 text-xs text-slate-500" x-text="expenseType === 'company'
                    ? 'Company-borne expense — no employee linkage required.'
                    : 'Employee expense claim for reimbursement.'"></p>
                @error('expense_type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            {{--
              Employee: Employee | Claim Date | Amount  (+ category full-width)
              Company: Claim Date | Amount | Expense Category (one row)
              When travel: Amount moves into travel block
            --}}
            <div class="grid grid-cols-1 gap-4"
                 :class="isTravel
                    ? (expenseType === 'company' ? 'md:grid-cols-2' : 'md:grid-cols-2')
                    : 'md:grid-cols-3'">

                <div x-show="expenseType === 'employee'" x-cloak>
                    <div class="mb-1 flex items-center justify-between gap-2">
                        <label for="employee_id" class="block text-sm font-medium text-gray-700">
                            Employee <span class="text-red-500">*</span>
                        </label>
                        <a href="{{ $employeeCreateUrl }}"
                           class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                            + Create
                        </a>
                    </div>
                    <select id="employee_id" name="employee_id"
                            x-bind:required="expenseType === 'employee'"
                            x-bind:disabled="expenseType !== 'employee'"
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

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Claim Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="claim_date" required
                           value="{{ old('claim_date', now()->toDateString()) }}"
                           class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('claim_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div x-show="!isTravel" x-cloak>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Amount (₹) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0.01"
                           x-model="amount"
                           x-bind:name="!isTravel ? 'amount' : null"
                           x-bind:required="!isTravel"
                           x-bind:disabled="isTravel"
                           placeholder="0.00"
                           class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                {{-- Company: free-text category in the same row --}}
                <template x-if="expenseType === 'company'">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Expense Category <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               name="claim_type"
                               required
                               value="{{ old('claim_type') }}"
                               maxlength="80"
                               placeholder="Type expense category"
                               class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('claim_type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </template>

                {{-- Employee: category list on its own full-width row --}}
                <template x-if="expenseType === 'employee'">
                    <div class="md:col-span-full">
                        <x-ui.searchable-select
                            name="claim_type"
                            label="Expense Category"
                            :options="$categoryOptions"
                            :value="old('claim_type')"
                            placeholder="Select expense category"
                            search-placeholder="Search Travel, Food, Fuel..."
                            :required="true"
                        />
                        @error('claim_type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </template>
            </div>

            {{-- Travel Related --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-800">Travel Related</p>
                    <p class="text-xs text-slate-500 mt-0.5">Turn on if this claim includes travel.</p>
                </div>
                <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5">
                    <button type="button"
                            @click="setTravel(true)"
                            :class="isTravel ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-50'"
                            class="rounded-md px-3 py-1.5 text-xs font-semibold transition">
                        Yes
                    </button>
                    <button type="button"
                            @click="setTravel(false)"
                            :class="!isTravel ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-50'"
                            class="rounded-md px-3 py-1.5 text-xs font-semibold transition">
                        No
                    </button>
                </div>
                <input type="hidden" name="is_travel_related" :value="isTravel ? 1 : 0">
            </div>

            <div x-show="isTravel" x-cloak class="space-y-4 rounded-xl border border-indigo-100 bg-indigo-50/20 p-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Distance Travelled <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="number" name="distance_km" step="0.01" min="0.01"
                                   x-model="distanceKm"
                                   @input="recalcAmount()"
                                   x-bind:required="isTravel"
                                   x-bind:disabled="!isTravel"
                                   placeholder="e.g. 2"
                                   class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 pr-12">
                            <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400">km</span>
                        </div>
                        @error('distance_km')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Petrol Cost / km <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="number" name="petrol_cost_per_km" step="0.01" min="0.01"
                                   x-model="petrolCostPerKm"
                                   @input="recalcAmount()"
                                   x-bind:required="isTravel"
                                   x-bind:disabled="!isTravel"
                                   placeholder="e.g. 3"
                                   class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 pr-14">
                            <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400">₹/km</span>
                        </div>
                        @error('petrol_cost_per_km')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Amount (₹) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.01" min="0.01"
                               x-model="amount"
                               x-bind:name="isTravel ? 'amount' : null"
                               x-bind:required="isTravel"
                               x-bind:disabled="!isTravel"
                               readonly
                               class="block w-full rounded-md border-gray-300 bg-slate-50 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <p class="mt-1 text-xs text-slate-500">Auto: Distance × Petrol cost / km</p>
                        @error('amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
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
                    <div>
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
                </div>
            </div>

            {{-- Attach Bill --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Attach Bill</label>
                <input type="file" name="receipt_file" accept=".pdf,.jpg,.jpeg,.png"
                       class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100">
                <p class="mt-1 text-xs text-slate-500">PDF, JPG, PNG up to 10MB</p>
                @error('receipt_file')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            {{-- Description --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="3"
                          class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                          placeholder="Details of the incurred expense...">{{ old('description') }}</textarea>
                @error('description')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center gap-3 pt-1">
                <x-ui.button type="submit" variant="primary">Submit Expense Claim</x-ui.button>
                <x-ui.button variant="secondary" :href="route('hrms.expense-claims.index')">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection

@push('scripts')
<script>
function expenseClaimForm({ expenseType, isTravel, amount, distanceKm, petrolCostPerKm }) {
    return {
        expenseType: expenseType === 'company' ? 'company' : 'employee',
        isTravel: !!isTravel,
        amount: amount === null || amount === undefined ? '' : String(amount),
        distanceKm: distanceKm === null || distanceKm === undefined ? '' : String(distanceKm),
        petrolCostPerKm: petrolCostPerKm === null || petrolCostPerKm === undefined ? '' : String(petrolCostPerKm),

        setTravel(on) {
            this.isTravel = !!on;
            if (this.isTravel) {
                this.recalcAmount();
            }
        },

        recalcAmount() {
            const distance = parseFloat(this.distanceKm);
            const rate = parseFloat(this.petrolCostPerKm);
            if (!Number.isFinite(distance) || !Number.isFinite(rate) || distance <= 0 || rate <= 0) {
                this.amount = '';
                return;
            }
            this.amount = (Math.round(distance * rate * 100) / 100).toFixed(2);
        },
    };
}
</script>
@endpush
