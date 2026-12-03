@extends('service.prints.layout')
@section('title', 'Warranty Claim Form')
@section('content')
<h1>Warranty Claim Form</h1>
<p class="meta">Ticket {{ $ticket->ticket_no }}</p>
<table>
    <tr><th>Customer</th><td>{{ $ticket->customer_name }}</td><th>Serial</th><td>{{ $ticket->serial_no ?: '—' }}</td></tr>
    <tr><th>Claim No</th><td>{{ $ticket->warranty?->warranty_claim_no ?: '—' }}</td><th>OEM Ticket</th><td>{{ $ticket->warranty?->oem_ticket_no ?: '—' }}</td></tr>
    <tr><th>OEM Centre</th><td>{{ $ticket->warranty?->oemCentre?->name ?: '—' }}</td><th>Status</th><td>{{ $ticket->warranty?->oem_status ?: '—' }}</td></tr>
    <tr><th>Parts covered</th><td colspan="3">{{ $ticket->warranty?->parts_covered ?: '—' }}</td></tr>
    <tr><th>Notes</th><td colspan="3">{{ $ticket->warranty?->notes ?: '—' }}</td></tr>
</table>
@endsection
