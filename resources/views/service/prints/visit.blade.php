@extends('service.prints.layout')
@section('title', 'Service Call Report')
@section('content')
<h1>Service Call Report</h1>
<p class="meta">Ticket {{ $ticket->ticket_no }} · Visit {{ $visit->visited_at?->format('d M Y H:i') }}</p>
<table>
    <tr><th>Customer</th><td>{{ $ticket->customer_name }}</td><th>Technician</th><td>{{ $visit->employee?->name ?: '—' }}</td></tr>
    <tr><th>Complaint</th><td colspan="3">{{ $visit->customer_complaint }}</td></tr>
    <tr><th>Problem identified</th><td colspan="3">{{ $visit->problem_identified }}</td></tr>
    <tr><th>Action taken</th><td colspan="3">{{ $visit->action_taken }}</td></tr>
    <tr><th>Parts replaced</th><td colspan="3">{{ $visit->parts_replaced ?: '—' }}</td></tr>
</table>
@endsection
