@extends('service.prints.layout')
@section('title', 'Installation Report')
@section('content')
<h1>Installation Report</h1>
<p class="meta">Ticket {{ $ticket->ticket_no }}</p>
<table>
    <tr><th>Customer</th><td>{{ $ticket->customer_name }}</td><th>Product</th><td>{{ $ticket->product?->name ?? $ticket->model_number }}</td></tr>
    <tr><th>Type</th><td>{{ $ticket->installation?->installation_type }}</td><th>Project</th><td>{{ $ticket->installation?->project_name ?: '—' }}</td></tr>
    <tr><th>Site</th><td colspan="3">{{ $ticket->installation?->site_address ?: $ticket->site_address }}</td></tr>
    <tr><th>Charges</th><td>{{ $ticket->installation?->installation_charges }}</td><th>Acknowledged</th><td>{{ $ticket->installation?->customer_acknowledged ? 'Yes' : 'No' }}</td></tr>
</table>
@endsection
