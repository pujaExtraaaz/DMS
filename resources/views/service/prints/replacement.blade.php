@extends('service.prints.layout')
@section('title', 'Product Replacement Approval')
@section('content')
<h1>Product Replacement Approval</h1>
<p class="meta">{{ $replacement->replacement_no }} · Ticket {{ $ticket->ticket_no }}</p>
<table>
    <tr><th>Customer</th><td colspan="3">{{ $ticket->customer_name }}</td></tr>
    <tr><th>Original product</th><td>{{ $replacement->product?->name ?? $ticket->product?->name }}</td><th>Serial</th><td>{{ $replacement->serial_no }}</td></tr>
    <tr><th>Replacement product</th><td>{{ $replacement->replacementProduct?->name ?: '—' }}</td><th>New serial</th><td>{{ $replacement->replacement_serial_no ?: '—' }}</td></tr>
    <tr><th>Reason</th><td colspan="3">{{ $replacement->reason }}</td></tr>
    <tr><th>Requested by</th><td>{{ $replacement->requester?->name }}</td><th>Status</th><td>{{ ucfirst($replacement->status) }}</td></tr>
</table>
@endsection
