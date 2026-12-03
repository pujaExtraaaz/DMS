@extends('layouts.dms')
@section('title', 'Approval Inbox')
@section('content')
<x-ui.page-header title="Approval Inbox" description="Documents waiting for your decision.">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('organization.approval-routes.index')">Manage Routes</x-ui.button>
    </x-slot>
</x-ui.page-header>

<x-ui.card>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Document</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Form</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Submitted</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Pending</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Status</th>
                    <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($rows as $row)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2 font-medium text-slate-900">{{ $row->title ?: ('#'.$row->id) }}</td>
                        <td class="px-3 py-2 text-slate-600">{{ str_replace('_', ' ', ucfirst($row->form_type)) }}</td>
                        <td class="px-3 py-2 text-slate-600">
                            <div>{{ $row->submitter?->name ?: '—' }}</div>
                            <div class="text-xs text-slate-400">{{ $row->submitted_at?->format('d M Y H:i') }}</div>
                        </td>
                        <td class="px-3 py-2 text-slate-600">
                            {{ $row->pendingApprover?->name ?: ($row->pending_approver_role ?: '—') }}
                        </td>
                        <td class="px-3 py-2">
                            <x-ui.badge variant="warning">{{ $row->statusLabel() }}</x-ui.badge>
                        </td>
                        <td class="px-3 py-2 text-right">
                            <x-ui.button variant="secondary" size="sm" :href="route('organization.approvals.show', $row)">Open</x-ui.button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-10">
                            <x-ui.empty-state title="Inbox clear" description="No pending approvals assigned to you." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
</x-ui.card>
@endsection
