@extends('layouts.dms')
@section('title', 'Approval Routes')
@section('content')
<x-ui.page-header title="Approval Routes" description="Configure multi-stage approval workflows for DMS documents.">
    <x-slot name="actions">
        <x-ui.button variant="primary" :href="route('organization.approval-routes.create')">+ Add Route</x-ui.button>
        <x-ui.button variant="secondary" :href="route('organization.approvals.index')">Inbox</x-ui.button>
    </x-slot>
</x-ui.page-header>

<x-ui.card>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Name</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Form</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Company</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Stages</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Status</th>
                    <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($templates as $template)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2 font-medium text-slate-900">{{ $template->name }}</td>
                        <td class="px-3 py-2 text-slate-600">{{ str_replace('_', ' ', ucfirst($template->form_type)) }}</td>
                        <td class="px-3 py-2 text-slate-600">{{ $template->company?->name ?? 'All companies' }}</td>
                        <td class="px-3 py-2 text-slate-600">
                            {{ $template->stages->pluck('stage_key')->map(fn ($k) => str_replace('_', ' ', $k))->implode(' → ') ?: '—' }}
                        </td>
                        <td class="px-3 py-2">
                            <x-ui.badge :variant="$template->is_active ? 'success' : 'neutral'">
                                {{ $template->is_active ? 'Active' : 'Inactive' }}
                            </x-ui.badge>
                        </td>
                        <td class="px-3 py-2 text-right">
                            <x-ui.button variant="secondary" size="sm" :href="route('organization.approval-routes.edit', $template)">Edit</x-ui.button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-10">
                            <x-ui.empty-state title="No approval routes yet" description="Create a route for purchase orders, expense claims, or service replacements." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-ui.card>
@endsection
