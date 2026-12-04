@extends('service.prints.layout')
@section('title', 'Service Material Return Note')
@section('content')
<h1>Service Material Return Note</h1>
<p class="meta">{{ $materialReturn->mrn_no }} · Ticket {{ $ticket->ticket_no }}</p>
<table>
    <tr><th>Customer</th><td colspan="3">{{ $ticket->customer_name }}</td></tr>
    <tr><th>Product</th><td>{{ $materialReturn->product?->name ?? $ticket->product?->name }}</td><th>Serial</th><td>{{ $materialReturn->serial_no }}</td></tr>
    <tr><th>Quantity</th><td>{{ $materialReturn->quantity }} {{ $materialReturn->uom?->code }}</td><th>Status</th><td>{{ ucfirst($materialReturn->status) }}</td></tr>
    <tr><th>Reason</th><td colspan="3">{{ $materialReturn->reason }}</td></tr>
</table>
@endsection