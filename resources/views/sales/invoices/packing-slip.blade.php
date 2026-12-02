<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Packing Slip - {{ $invoice->invoice_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            font-family: Arial, Helvetica, sans-serif;
            color: #111;
            background: #fff;
            font-size: 13px;
        }
        .sheet { max-width: 800px; margin: 0 auto; }
        .header {
            text-align: center;
            margin-bottom: 28px;
            padding-bottom: 16px;
            border-bottom: 2px solid #222;
        }
        .header img {
            max-height: 64px;
            max-width: 220px;
            object-fit: contain;
            margin-bottom: 8px;
        }
        .company-name {
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 0.02em;
            margin: 0 0 4px;
        }
        .doc-title {
            margin: 8px 0 0;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .meta {
            margin: 6px 0 0;
            color: #444;
            font-size: 12px;
        }
        .box {
            border: 1px solid #333;
            border-radius: 6px;
            padding: 14px 16px;
            margin-bottom: 18px;
            page-break-inside: avoid;
        }
        .box-title {
            font-size: 15px;
            font-weight: 700;
            margin: 0 0 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid #ccc;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            text-align: left;
            padding: 6px 4px;
            border-bottom: 1px solid #e5e5e5;
            vertical-align: top;
        }
        th {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #555;
        }
        .empty {
            color: #888;
            font-style: italic;
            padding: 8px 0;
        }
        .actions {
            text-align: right;
            margin-bottom: 16px;
        }
        .actions button {
            border: 1px solid #333;
            background: #111;
            color: #fff;
            padding: 8px 14px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        @media print {
            body { padding: 8px; }
            .actions { display: none !important; }
        }
    </style>
</head>
<body>
@php
    $companyName = $company?->name ?? $company?->legal_name ?? 'Company';
    $logoUrl = $company?->logo_url;
@endphp
<div class="sheet">
    <div class="actions">
        <button type="button" onclick="window.print()">Print Packing Slip</button>
    </div>

    <div class="header">
        @if($logoUrl)
            <img src="{{ $logoUrl }}" alt="{{ $companyName }}">
        @endif
        <h1 class="company-name">{{ $companyName }}</h1>
        <p class="doc-title">Packing Slip</p>
        <p class="meta">
            Invoice No: <strong>{{ $invoice->invoice_no }}</strong>
            @if($invoice->invoice_date)
                &nbsp;|&nbsp; Date: {{ $invoice->invoice_date->format('d-M-Y') }}
            @endif
            @if($invoice->customer)
                &nbsp;|&nbsp; Party: {{ $invoice->customer->name }}
            @endif
        </p>
    </div>

    @forelse($packingSlip->boxes as $box)
        <section class="box">
            <h2 class="box-title">Box {{ $box->box_no }}</h2>
            @if($box->items->isEmpty())
                <p class="empty">No products assigned to this box.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th style="width: 48px;">#</th>
                            <th>Product Name</th>
                            <th style="width: 140px;">Invoice No.</th>
                            <th style="width: 90px;">Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($box->items as $i => $item)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $item->product_name }}</td>
                                <td>{{ $invoice->invoice_no }}</td>
                                <td>{{ rtrim(rtrim(number_format((float) ($item->quantity ?? 0), 4, '.', ''), '0'), '.') ?: '0' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @empty
        <p class="empty">No packing boxes found.</p>
    @endforelse
</div>

@if(!empty($autoPrint))
<script>
    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 250);
    });
</script>
@endif
</body>
</html>
