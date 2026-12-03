@extends('service.prints.layout')
@section('title', 'Customer Complaint Form')
@section('content')
<h1>Customer Complaint Form</h1>
<p class="meta">Ticket {{ $ticket->ticket_no }} · {{ $ticket->created_at?->format('d M Y H:i') }}</p>
<table>
    <tr><th>Customer</th><td>{{ $ticket->customer_name }}</td><th>Contact</th><td>{{ $ticket->contact_person }} / {{ $ticket->contact_mobile }}</td></tr>
    <tr><th>Product</th><td>{{ $ticket->product?->name ?? $ticket->model_number }}</td><th>Serial</th><td>{{ $ticket->serial_no ?: '—' }}</td></tr>
    <tr><th>Problem</th><td colspan="3">{{ $ticket->problem_description }}</td></tr>
    <tr><th>Assigned</th><td>{{ $ticket->assignedEmployee?->name ?: '—' }}</td><th>Status</th><td>{{ $ticket->statusLabel() }}</td></tr>
</table>
@if($ticket->visits->isNotEmpty())
<h2>Visit notes</h2>
@foreach($ticket->visits as $visit)
<p><strong>{{ $visit->visited_at?->format('d M Y') }}</strong> — {{ $visit->customer_complaint ?: $visit->action_taken }}</p>
@endforeach
@endif
@endsection
