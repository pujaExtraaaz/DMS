@extends('service.prints.layout')
@section('title', 'Preventive Maintenance Report')
@section('content')
<h1>Preventive Maintenance Report</h1>
<p class="meta">Ticket {{ $ticket->ticket_no }} · {{ $ticket->customer_name }}</p>
<table>
    <thead><tr><th>#</th><th>Checklist item</th><th>OK</th><th>Remarks</th></tr></thead>
    <tbody>
        @forelse($ticket->pmChecklists as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $row->checklist_item }}</td>
                <td>{{ $row->is_ok ? 'Yes' : 'No' }}</td>
                <td>{{ $row->remarks ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="4">No checklist items recorded.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
