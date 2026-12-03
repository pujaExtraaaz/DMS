@extends('layouts.dms')
@section('title', $template->exists ? 'Edit Approval Route' : 'Create Approval Route')
@section('content')
<x-ui.page-header :title="$template->exists ? 'Edit Approval Route' : 'Create Approval Route'">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('organization.approval-routes.index')">Back</x-ui.button>
    </x-slot>
</x-ui.page-header>

@php
    $oldStages = old('stages', $template->exists
        ? $template->stages->map(fn ($s) => [
            'stage_key' => $s->stage_key,
            'stage_label' => $s->stage_label,
            'approver_role' => $s->approver_role,
            'approver_user_id' => $s->approver_user_id,
        ])->values()->all()
        : [['stage_key' => 'approved', 'stage_label' => 'Approved By', 'approver_role' => '', 'approver_user_id' => '']]
    );
@endphp

<x-ui.card>
    <form method="POST"
          action="{{ $template->exists ? route('organization.approval-routes.update', $template) : route('organization.approval-routes.store') }}"
          class="space-y-6 max-w-4xl"
          x-data="{ stages: @js($oldStages) }">
        @csrf
        @if($template->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-ui.input name="name" label="Route Name" :value="old('name', $template->name)" required />

            <x-ui.select name="form_type" label="Form Type" required>
                @foreach($formTypes as $code => $label)
                    <option value="{{ $code }}" @selected(old('form_type', $template->form_type) === $code)>{{ $label }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.select name="company_id" label="Company">
                <option value="">All companies</option>
                @foreach($companies as $company)
                    <option value="{{ $company->id }}" @selected((string) old('company_id', $template->company_id) === (string) $company->id)>{{ $company->name }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.input name="department_id" label="Department ID (optional)" type="number" :value="old('department_id', $template->department_id)" />
        </div>

        <div class="flex flex-wrap gap-6">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $template->is_active ?? true)) class="rounded border-gray-300 text-indigo-600">
                Active
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="allow_self_approve" value="1" @checked(old('allow_self_approve', $template->allow_self_approve ?? false)) class="rounded border-gray-300 text-indigo-600">
                Allow self-approve
            </label>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-800">Stages (in sequence)</h3>
                <button type="button" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        @click="stages.push({ stage_key: 'approved', stage_label: '', approver_role: '', approver_user_id: '' })">
                    + Stage
                </button>
            </div>

            <template x-for="(stage, index) in stages" :key="index">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 rounded-xl border border-slate-200 p-3 bg-slate-50/60">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Stage</label>
                        <select :name="`stages[${index}][stage_key]`" x-model="stage.stage_key" class="block w-full rounded-lg border-gray-300 text-sm" required>
                            @foreach($stageKeys as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Label</label>
                        <input type="text" :name="`stages[${index}][stage_label]`" x-model="stage.stage_label" class="block w-full rounded-lg border-gray-300 text-sm" placeholder="Optional">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Approver role</label>
                        <input type="text" :name="`stages[${index}][approver_role]`" x-model="stage.approver_role" class="block w-full rounded-lg border-gray-300 text-sm" placeholder="e.g. finance">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Approver user</label>
                        <select :name="`stages[${index}][approver_user_id]`" x-model="stage.approver_user_id" class="block w-full rounded-lg border-gray-300 text-sm">
                            <option value="">Any matching role</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="mt-1 text-[11px] text-rose-600" @click="if (stages.length > 1) stages.splice(index, 1)" x-show="stages.length > 1">Remove</button>
                    </div>
                </div>
            </template>
        </div>

        <div class="flex justify-end gap-2">
            <x-ui.button variant="secondary" :href="route('organization.approval-routes.index')">Cancel</x-ui.button>
            <x-ui.button variant="primary" type="submit">{{ $template->exists ? 'Update Route' : 'Create Route' }}</x-ui.button>
        </div>
    </form>
</x-ui.card>
@endsection
