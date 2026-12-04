<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proforma Invoice - {{ $proforma->proforma_no }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm 8mm 12mm 8mm;
            @bottom-right {
                content: "Page " counter(page) " of " counter(pages);
                font-size: 8.5pt;
                color: #64748b;
            }
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            background: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #0f172a;
            font-size: 11px;
            line-height: 1.4;
        }

        .toolbar {
            max-width: 960px;
            margin: 16px auto;
            padding: 8px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .toolbar-left, .toolbar-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .toolbar a, .toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
        }

        .toolbar a:hover, .toolbar button:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        .toolbar .btn-primary {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #ffffff;
        }

        .toolbar .btn-primary:hover {
            background: #4338ca;
        }

        .doc-wrapper {
            max-width: 960px;
            margin: 0 auto 32px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 20px 24px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        .header-top {
            display: table;
            width: 100%;
            margin-bottom: 8px;
            padding-bottom: 6px;
            border-bottom: 1px dashed #cbd5e1;
        }

        .badge-recipient {
            display: inline-block;
            border: 1px solid #475569;
            padding: 2px 8px;
            font-weight: 700;
            font-size: 9.5px;
            text-transform: uppercase;
            border-radius: 3px;
        }

        .doc-header {
            display: table;
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 12px;
        }

        .header-cell { display: table-cell; vertical-align: top; }
        .header-left { width: 58%; }
        .header-right { width: 42%; text-align: right; }

        .company-name {
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 2px;
        }

        .doc-title {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: #4f46e5;
            text-transform: uppercase;
        }

        .meta-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .meta-table td { padding: 2px 0; font-size: 10.5px; }

        .parties-grid {
            display: table;
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            margin-bottom: 12px;
            page-break-inside: avoid;
        }

        .party-col {
            display: table-cell;
            width: 50%;
            padding: 8px 12px;
            vertical-align: top;
        }

        .party-col:first-child { border-right: 1px solid #cbd5e1; }

        .box-title {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin-bottom: 3px;
        }

        .party-name {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 2px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .items-table th, .items-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 7px;
            font-size: 10px;
        }

        .items-table th {
            background: #f1f5f9;
            color: #334155;
            font-weight: 700;
            text-align: left;
            text-transform: uppercase;
            font-size: 9px;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
        .font-bold { font-weight: 700; }

        .bottom-layout {
            display: table;
            width: 100%;
            margin-top: 8px;
            page-break-inside: avoid;
        }

        .bottom-left {
            display: table-cell;
            width: 56%;
            vertical-align: top;
            padding-right: 14px;
        }

        .bottom-right {
            display: table-cell;
            width: 44%;
            vertical-align: top;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #cbd5e1;
        }

        .summary-table td {
            padding: 4px 8px;
            border: 1px solid #e2e8f0;
            font-size: 10.5px;
        }

        .summary-table .grand-total-row {
            background: #f8fafc;
            font-weight: 700;
            font-size: 12.5px;
            color: #0f172a;
            border-top: 2px solid #0f172a;
        }

        .info-card {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 7px 10px;
            margin-bottom: 7px;
            background: #f8fafc;
            font-size: 10px;
        }

        .sign-area {
            display: table;
            width: 100%;
            margin-top: 30px;
            page-break-inside: avoid;
        }

        .sign-box {
            display: table-cell;
            width: 50%;
            text-align: center;
            vertical-align: bottom;
            padding-top: 35px;
        }

        .sign-line {
            display: inline-block;
            width: 80%;
            border-top: 1px dashed #64748b;
            padding-top: 4px;
            font-size: 9.5px;
            color: #475569;
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                font-size: 9.5pt !important;
            }
            .toolbar, .no-print {
                display: none !important;
            }
            .doc-wrapper {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 8px 12px !important;
                border: none !important;
                box-shadow: none !important;
            }
            .items-table th {
                background: #f1f5f9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
            .avoid-break { page-break-inside: avoid; }
        }
    </style>
</head>
<body>

@php
    $company = ($company ?? null) ?: ($proforma->company ?? \App\Domains\Organization\Models\Company::resolveCurrent() ?? \App\Domains\Organization\Models\Company::query()->first());
    $companyName = $company?->name ?? config('app.name');
    $customer = $proforma->customer;
    $amountWords = \App\Support\DocumentExporter::numberToIndianWords((float) $proforma->grand_total);
    $billingAddr = $proforma->billing_address ?: ($customer?->address ?: '—');
    $deliveryAddr = $proforma->shipping_address ?: ($proforma->billing_address ?: ($customer?->shipping_address ?: ($customer?->address ?: '—')));
    $isIntra = ($proforma->tax_type === 'intra') || (! $proforma->tax_type && ((float) $proforma->cgst_amount > 0 || (float) $proforma->sgst_amount > 0));
@endphp

@if(empty($isPdf))
<div class="toolbar no-print">
    <div class="toolbar-left">
        <a href="{{ route('proforma-invoices.show', $proforma) }}" title="Return to Proforma Invoice">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back
        </a>
        <div style="font-size: 11px; color: #475569; margin-left: 6px;">
            <strong>Template:</strong> Standard Proforma Invoice &nbsp;|&nbsp; <strong>Format:</strong> A4 Portrait
        </div>
    </div>

    <div class="toolbar-right">
        <button class="btn-primary" type="button" onclick="window.print()" title="Print Proforma Invoice">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Print
        </button>
        <a href="{{ route('proforma-invoices.pdf', $proforma) }}" class="btn-primary" title="Download PDF">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Download PDF
        </a>
    </div>
</div>
@endif

<div class="doc-wrapper">
    <div class="header-top">
        <div style="display: table-cell; vertical-align: middle; color: #64748b; font-size: 9px;">
            Document Type: Proforma Invoice &nbsp;|&nbsp; Status: {{ ucfirst($proforma->status) }}
        </div>
        <div style="display: table-cell; text-align: right; vertical-align: middle;">
            <span class="badge-recipient">PROFORMA / QUOTATION COPY</span>
        </div>
    </div>

    <div class="doc-header">
        <div class="header-cell header-left">
            @if($company?->logo_url)
                <div style="margin-bottom: 6px;">
                    <img src="{{ $company->logo_url }}" alt="{{ $companyName }}" style="max-height: 48px; max-width: 180px; object-fit: contain;">
                </div>
            @endif
            <div class="company-name">{{ $companyName }}</div>
            @if($company?->legal_name && $company->legal_name !== $companyName)
                <div style="color: #475569; font-size: 10px;">{{ $company->legal_name }}</div>
            @endif
            @if($company?->gstin)
                <div><strong>GSTIN:</strong> {{ $company->gstin }}</div>
            @endif
            @if($company?->pan)
                <div><strong>PAN:</strong> {{ $company->pan }}</div>
            @endif
            @if($company?->cin)
                <div><strong>CIN:</strong> {{ $company->cin }}</div>
            @endif
            @if($company?->address)
                <div>{{ $company->address }}</div>
            @endif
            @if($company?->state)
                <div>{{ $company->state }} @if($company?->pincode)- {{ $company->pincode }}@endif</div>
            @endif
            @if($company?->phone || $company?->email)
                <div style="color: #475569;">
                    @if($company?->phone) Tel: {{ $company->phone }} @endif
                    @if($company?->email) | Email: {{ $company->email }} @endif
                </div>
            @endif
        </div>

        <div class="header-cell header-right">
            <div class="doc-title">PROFORMA INVOICE</div>
            <div style="font-size: 8.5px; color: #64748b; font-weight: 600;">(Not a Tax Invoice)</div>
            <table class="meta-table">
                <tr>
                    <td class="font-bold text-right" style="width: 50%;">Proforma No:</td>
                    <td class="text-right font-mono" style="width: 50%; font-weight: 700;">{{ $proforma->proforma_no }}</td>
                </tr>
                <tr>
                    <td class="font-bold text-right">Invoice Date:</td>
                    <td class="text-right">{{ $proforma->invoice_date?->format('d/m/Y') }}</td>
                </tr>
                @if($proforma->valid_until)
                <tr>
                    <td class="font-bold text-right">Valid Until:</td>
                    <td class="text-right">{{ $proforma->valid_until->format('d/m/Y') }}</td>
                </tr>
                @endif
                @if($proforma->reference_no || $proforma->other_references)
                <tr>
                    <td class="font-bold text-right">Reference No:</td>
                    <td class="text-right">{{ $proforma->other_references ?: $proforma->reference_no }}</td>
                </tr>
                @endif
                @if($proforma->place_of_supply_state)
                <tr>
                    <td class="font-bold text-right">Place of Supply:</td>
                    <td class="text-right">{{ $proforma->place_of_supply_state }}</td>
                </tr>
                @endif
            </table>
        </div>
    </div>

    <div class="parties-grid">
        <div class="party-col">
            <div class="box-title">Billed To (Customer)</div>
            <div class="party-name">{{ $customer?->name ?? '—' }}</div>
            <div>{{ $billingAddr }}</div>
            @if($proforma->customer_gstin || $customer?->gstin)
                <div><strong>GSTIN:</strong> {{ $proforma->customer_gstin ?: $customer?->gstin }}</div>
            @endif
            @if($proforma->customer_pan || $customer?->pan)
                <div><strong>PAN:</strong> {{ $proforma->customer_pan ?: $customer?->pan }}</div>
            @endif
            @if($customer?->phone)
                <div><strong>Phone:</strong> {{ $customer->phone }}</div>
            @endif
        </div>
        <div class="party-col">
            <div class="box-title">Shipped To (Consignee / Delivery)</div>
            <div class="party-name">{{ $customer?->shipping_name ?: ($customer?->name ?? '—') }}</div>
            <div>{{ $deliveryAddr }}</div>
            @if($proforma->delivery_state || $proforma->place_of_supply_state)
                <div><strong>State:</strong> {{ $proforma->delivery_state ?: $proforma->place_of_supply_state }}</div>
            @endif
        </div>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 28%;">Description of Goods / Services</th>
                <th style="width: 9%;">HSN/SAC</th>
                <th style="width: 9%;">Batch</th>
                <th class="text-right" style="width: 8%;">Qty</th>
                <th style="width: 6%;">UOM</th>
                <th class="text-right" style="width: 9%;">Rate</th>
                <th class="text-right" style="width: 8%;">Disc</th>
                <th class="text-right" style="width: 9%;">GST</th>
                <th class="text-right" style="width: 10%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($proforma->items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $item->item_name ?? $item->description ?? '—' }}</td>
                    <td class="font-mono">{{ $item->hsn_code ?: '—' }}</td>
                    <td class="font-mono">{{ $item->batch_no ?: '—' }}</td>
                    <td class="text-right font-mono">{{ number_format((float) $item->quantity, 2) }}</td>
                    <td>{{ $item->uom?->code ?? $item->uom?->name ?? '—' }}</td>
                    <td class="text-right font-mono">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="text-right font-mono">{{ number_format((float) $item->discount_amount, 2) }}</td>
                    <td class="text-right font-mono">
                        {{ number_format((float) $item->tax_rate, 1) }}%<br>
                        <span style="color:#64748b; font-size:8.5px;">₹{{ number_format((float) $item->tax_amount, 2) }}</span>
                    </td>
                    <td class="text-right font-mono font-bold">₹{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="bottom-layout avoid-break">
        <div class="bottom-left">
            <div class="info-card">
                <div class="box-title">Amount in Words</div>
                <div class="font-bold" style="color: #1e293b; font-size: 10.5px;">{{ $amountWords }}</div>
            </div>

            @if($proforma->notes)
                <div class="info-card">
                    <div class="box-title">Notes / Remarks</div>
                    <div style="white-space: pre-line;">{{ $proforma->notes }}</div>
                </div>
            @endif

            @if($proforma->terms_and_conditions || $company?->selling_terms_and_conditions)
                <div class="info-card">
                    <div class="box-title">Terms &amp; Conditions</div>
                    <div style="white-space: pre-line; font-size: 9.5px; color: #475569;">{{ $proforma->terms_and_conditions ?: $company?->selling_terms_and_conditions }}</div>
                </div>
            @endif

            @if($company?->bank_name || $company?->upi_id)
                <div class="info-card">
                    <div class="box-title">Bank Details</div>
                    @if($company?->bank_name)
                        <div><strong>Bank:</strong> {{ $company->bank_name }} &nbsp;|&nbsp; <strong>A/C:</strong> {{ $company->bank_account_no }} &nbsp;|&nbsp; <strong>IFSC:</strong> {{ $company->bank_ifsc }}</div>
                    @endif
                    @if($company?->upi_id)
                        <div><strong>UPI ID:</strong> {{ $company->upi_id }}</div>
                    @endif
                </div>
            @endif
        </div>

        <div class="bottom-right">
            <table class="summary-table">
                <tr>
                    <td style="width: 55%; color: #475569;">Subtotal:</td>
                    <td class="text-right font-mono" style="width: 45%;">₹{{ number_format((float) $proforma->subtotal, 2) }}</td>
                </tr>
                @if((float) $proforma->discount_amount > 0)
                <tr>
                    <td style="color: #475569;">Total Discount:</td>
                    <td class="text-right font-mono">-₹{{ number_format((float) $proforma->discount_amount, 2) }}</td>
                </tr>
                @endif
                <tr>
                    <td style="color: #475569;">Taxable Amount:</td>
                    <td class="text-right font-mono">₹{{ number_format((float) $proforma->taxable_amount, 2) }}</td>
                </tr>
                @if($isIntra)
                <tr>
                    <td style="color: #475569;">Central Tax (CGST):</td>
                    <td class="text-right font-mono">₹{{ number_format((float) $proforma->cgst_amount, 2) }}</td>
                </tr>
                <tr>
                    <td style="color: #475569;">State Tax (SGST):</td>
                    <td class="text-right font-mono">₹{{ number_format((float) $proforma->sgst_amount, 2) }}</td>
                </tr>
                @else
                <tr>
                    <td style="color: #475569;">Integrated Tax (IGST):</td>
                    <td class="text-right font-mono">₹{{ number_format((float) $proforma->igst_amount, 2) }}</td>
                </tr>
                @endif
                @if((float) $proforma->round_off != 0)
                <tr>
                    <td style="color: #475569;">Round Off:</td>
                    <td class="text-right font-mono">{{ (float) $proforma->round_off > 0 ? '+' : '' }}₹{{ number_format((float) $proforma->round_off, 2) }}</td>
                </tr>
                @endif
                <tr class="grand-total-row">
                    <td>Grand Total:</td>
                    <td class="text-right font-mono">₹{{ number_format((float) $proforma->grand_total, 2) }}</td>
                </tr>
            </table>

            <div class="sign-area">
                <div class="sign-box">
                    <span class="sign-line">Customer's Signature</span>
                </div>
                <div class="sign-box">
                    <span class="sign-line">For {{ $companyName }}<br>Authorized Signatory</span>
                </div>
            </div>
        </div>
    </div>
</div>

@if(!empty($isPdf))
<script type="text/php">
if (isset($pdf)) {
    $pdf->page_text(500, 815, "Page {PAGE_NUM} of {PAGE_COUNT}", null, 8, array(0.39, 0.45, 0.55));
}
</script>
@endif

@if(!empty($autoPrint))
<script>
window.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        window.print();
    }, 350);
});
</script>
@endif
</body>
</html>
