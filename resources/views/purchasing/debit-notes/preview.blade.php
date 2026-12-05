<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debit Note - {{ $debitNote->debit_note_no }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            background: {{ $isPdf ? '#ffffff' : '#f1f5f9' }};
            font-family: DejaVu Sans, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #0f172a;
            font-size: 10px;
            line-height: 1.35;
        }

        .toolbar {
            max-width: 210mm;
            margin: 14px auto;
            padding: 10px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .toolbar a, .toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
        }

        .toolbar a:hover, .toolbar button:hover {
            background: #f8fafc;
        }

        .toolbar .btn-primary {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #ffffff;
            padding: 4px 9px;
            font-size: 11px;
            min-height: 28px;
        }

        .toolbar .btn-primary:hover {
            background: #4338ca;
        }

        .toolbar .btn-success {
            background: #059669;
            border-color: #059669;
            color: #ffffff;
            padding: 4px 9px;
            font-size: 11px;
            min-height: 28px;
        }

        .toolbar .btn-success:hover {
            background: #047857;
        }

        .sheet-wrap {
            width: 100%;
            max-width: {{ $isPdf ? '100%' : '210mm' }};
            margin: {{ $isPdf ? '0' : '0 auto 24px auto' }};
            background: #ffffff;
            padding: {{ $isPdf ? '0' : '12px' }};
            box-shadow: {{ $isPdf ? 'none' : '0 2px 8px rgba(15, 23, 42, 0.08)' }};
        }

        .doc-title-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3px;
        }

        .doc-title-bar td {
            padding: 2px 0;
        }

        .doc-title-center {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .doc-title-right {
            text-align: right;
            font-size: 9px;
            font-style: italic;
            color: #334155;
            width: 34%;
        }

        .cn-outer {
            width: 100%;
            border: 1px solid #111827;
            border-collapse: collapse;
        }

        .cn-outer td, .cn-outer th {
            vertical-align: top;
        }

        .header-split {
            width: 100%;
            border-collapse: collapse;
        }

        .header-split > tbody > tr > td {
            width: 50%;
            padding: 0;
        }

        .header-left-col {
            border-right: 1px solid #111827;
        }

        .party-block {
            padding: 5px 7px;
            border-bottom: 1px solid #111827;
        }

        .party-block.last {
            border-bottom: none;
        }

        .company-header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .company-logo-cell {
            width: 66px;
            padding-right: 7px;
            vertical-align: top;
        }

        .company-logo-cell img {
            max-width: 62px;
            max-height: 54px;
            object-fit: contain;
        }

        .company-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .party-label {
            font-size: 9px;
            color: #334155;
            margin-bottom: 1px;
        }

        .party-name {
            font-size: 10.5px;
            font-weight: 700;
        }

        .kv-mini {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }

        .kv-mini td {
            padding: 0.5px 0;
            font-size: 9.5px;
        }

        .kv-mini td.k {
            width: 34%;
            color: #1e293b;
        }

        .kv-mini td.sep {
            width: 3%;
        }

        .kv-mini td.v {
            width: 63%;
        }

        .meta-grid {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-grid td {
            width: 50%;
            padding: 4px 6px;
            border-bottom: 1px solid #111827;
            border-right: 1px solid #111827;
            min-height: 26px;
        }

        .meta-grid td.no-right {
            border-right: none;
        }

        .meta-grid tr.last td {
            border-bottom: none;
        }

        .meta-label-sm {
            font-size: 8.5px;
            color: #334155;
        }

        .meta-val-sm {
            font-size: 10px;
            font-weight: 700;
            margin-top: 1px;
            min-height: 12px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            border-top: 1px solid #111827;
        }

        .items-table thead {
            display: table-header-group;
        }

        .items-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .items-table th {
            border-bottom: 1px solid #111827;
            border-right: 1px solid #111827;
            padding: 4px 4px;
            font-size: 9.5px;
            font-weight: 600;
            text-align: center;
            background: #f8fafc;
        }

        .items-table th:last-child,
        .items-table td:last-child {
            border-right: none;
        }

        .items-table td {
            border-right: 1px solid #111827;
            padding: 2.5px 5px;
            font-size: 9.5px;
        }

        .items-table tr.item-row td {
            padding-top: 3px;
            padding-bottom: 3px;
        }

        .items-table tr.tax-summary-row td {
            padding-top: 2px;
            padding-bottom: 2px;
        }

        .items-table tr.subtotal-line td.amount-cell {
            border-top: 1px solid #111827;
            padding-top: 3px;
        }

        .items-table tr.total-row td {
            border-top: 1px solid #111827;
            border-bottom: 1px solid #111827;
            padding: 4px 5px;
            font-weight: 700;
            font-size: 10px;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .font-bold { font-weight: 700; }

        .words-bar {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1px solid #111827;
        }

        .words-bar td {
            padding: 4px 7px;
        }

        .tax-breakdown-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1px solid #111827;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .tax-breakdown-table th,
        .tax-breakdown-table td {
            border-right: 1px solid #111827;
            border-bottom: 1px solid #111827;
            padding: 3px 5px;
            font-size: 9.5px;
        }

        .tax-breakdown-table th:last-child,
        .tax-breakdown-table td:last-child {
            border-right: none;
        }

        .tax-breakdown-table tr:last-child td {
            border-bottom: none;
        }

        .footer-split {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .footer-split td {
            padding: 5px 7px;
            vertical-align: top;
        }

        .sign-box {
            border-top: 1px solid #111827;
            border-left: 1px solid #111827;
            padding: 5px 8px;
            text-align: right;
            min-height: 62px;
        }

        .comp-gen-note {
            text-align: center;
            font-size: 9px;
            color: #334155;
            margin-top: 4px;
        }

        @media print {
            html, body {
                background: #ffffff !important;
            }
            .toolbar {
                display: none !important;
            }
            .sheet-wrap {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>
@php
    $copyType = $copyType ?? request('copy_type', request('copy', 'original'));
    $copies = (int) ($copies ?? request('copies', ($copyType === 'all' ? 3 : 1)));
    $copiesList = $copiesList ?? \App\Http\Controllers\Sales\InvoiceController::resolveCopies($copyType, $copies);
@endphp
@if(! $isPdf)
    <div class="toolbar">
        <div class="toolbar-group">
            <a href="{{ route('purchasing.debit-notes.show', $debitNote) }}">&larr; Back to Debit Note</a>
            <span style="font-size: 12px; color: #64748b;">
                {{ $debitNote->debit_note_no }} · {{ $debitNote->debit_note_date?->format('d M Y') }}
            </span>
            <form method="GET" action="{{ route('purchasing.debit-notes.preview', $debitNote) }}" style="display:inline-flex; align-items:center; gap:6px; margin-left:8px;">
                <label style="font-size:11px; color:#64748b;">Copy:</label>
                <select name="copy_type" onchange="this.form.submit()" style="padding:3px 6px; font-size:11px; border:1px solid #cbd5e1; border-radius:4px;">
                    <option value="original" @selected($copyType === 'original')>Original for Recipient</option>
                    <option value="duplicate" @selected($copyType === 'duplicate')>Duplicate for Transporter</option>
                    <option value="triplicate" @selected($copyType === 'triplicate')>Triplicate for Supplier</option>
                    <option value="all" @selected($copyType === 'all')>All Copies (Original + Duplicate + Triplicate)</option>
                </select>
            </form>
        </div>
        <div class="toolbar-group">
            <button type="button" class="btn-primary" onclick="window.print()">Print Debit Note</button>
            <a href="{{ route('purchasing.debit-notes.pdf', ['debitNote' => $debitNote, 'copy_type' => $copyType]) }}" class="btn-success">Download PDF</a>
        </div>
    </div>
@endif

@php
    $companyName = $company?->legal_name ?: ($company?->name ?: config('app.name', 'Company'));
    $companyAddrParts = array_filter([
        $company?->address,
        $company?->city,
        trim(implode(' - ', array_filter([$company?->state, $company?->pincode]))),
        $company?->country,
    ]);
    $companyFullAddress = implode(', ', $companyAddrParts);
    $accHolder = $company?->legal_name ?: ($company?->name ?: '');
    $branchIfsc = trim(implode(' & ', array_filter([$company?->bank_branch, $company?->bank_ifsc])));
    $signatureUrl = $company?->digital_signature_url ?? null;
@endphp

@foreach($copiesList as $copyIdx => $copyDesignation)
<div class="sheet-wrap" @if($copyIdx < count($copiesList) - 1) style="page-break-after: always;" @endif>
    <table class="doc-title-bar">
        <tr>
            <td style="width: 34%;"></td>
            <td class="doc-title-center">Debit Note</td>
            <td class="doc-title-right">@if(filled($copyDesignation))({{ strtoupper($copyDesignation) }})@endif</td>
        </tr>
    </table>

    <table class="cn-outer">
        <tr>
            <td style="padding: 0;">
                <table class="header-split">
                    <tr>
                        <!-- Left Column: Company, Consignee, Buyer -->
                        <td class="header-left-col">
                            <div class="party-block">
                                <table class="company-header-table">
                                    <tr>
                                        @if($logoSrc)
                                            <td class="company-logo-cell">
                                                <img src="{{ $logoSrc }}" alt="{{ $companyName }}">
                                            </td>
                                        @endif
                                        <td>
                                            <div class="company-title">{{ $companyName }}</div>
                                            @if($companyFullAddress !== '')
                                                <div>{{ $companyFullAddress }}</div>
                                            @endif
                                            @if($company?->udyam_registration_no)
                                                <div>UDYAM : {{ $company->udyam_registration_no }}@if($company?->msme_category) ({{ $company->msme_category }})@endif</div>
                                            @endif
                                            @if($company?->gstin)
                                                <div>GSTIN/UIN: <strong>{{ $company->gstin }}</strong></div>
                                            @endif
                                            @if($company?->state || $companyStateCode)
                                                <div>State Name : {{ $company?->state ?? '—' }}@if($companyStateCode), Code : {{ $companyStateCode }}@endif</div>
                                            @endif
                                            @if($company?->phone)
                                                <div>Contact : {{ $company->phone }}</div>
                                            @endif
                                            @if($company?->email)
                                                <div>E-Mail : {{ $company->email }}</div>
                                            @endif
                                            @if($company?->website)
                                                <div>{{ $company->website }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>

                            <div class="party-block">
                                <div class="party-label">Consignee (Ship to)</div>
                                <div class="party-name">{{ $consignee['name'] }}</div>
                                @if($consignee['address'] !== '')
                                    <div>{{ $consignee['address'] }}</div>
                                @endif
                                @if($consignee['city'] !== '' || $consignee['state'] !== '' || $consignee['pincode'] !== '')
                                    <div>{{ implode(', ', array_filter([$consignee['city'], trim(implode(' - ', array_filter([$consignee['state'], $consignee['pincode']])))])) }}</div>
                                @endif
                                <table class="kv-mini">
                                    <tr><td class="k">GSTIN/UIN</td><td class="sep">:</td><td class="v">{{ $consignee['gstin'] ?: 'URP' }}</td></tr>
                                    @if($consignee['pan'] !== '')
                                        <tr><td class="k">PAN/IT No</td><td class="sep">:</td><td class="v">{{ $consignee['pan'] }}</td></tr>
                                    @endif
                                    <tr><td class="k">State Name</td><td class="sep">:</td><td class="v">{{ $consignee['state'] ?: '—' }}@if($consignee['state_code']), Code : {{ $consignee['state_code'] }}@endif</td></tr>
                                    @if($consignee['contact_person'] !== '')
                                        <tr><td class="k">Contact person</td><td class="sep">:</td><td class="v">{{ $consignee['contact_person'] }}</td></tr>
                                    @endif
                                    @if($consignee['phone'] !== '')
                                        <tr><td class="k">Contact</td><td class="sep">:</td><td class="v">{{ $consignee['phone'] }}</td></tr>
                                    @endif
                                    @if($consignee['email'] !== '')
                                        <tr><td class="k">E-Mail</td><td class="sep">:</td><td class="v">{{ $consignee['email'] }}</td></tr>
                                    @endif
                                </table>
                            </div>

                            <div class="party-block last">
                                <div class="party-label">Buyer (Bill to)</div>
                                <div class="party-name">{{ $buyer['name'] }}</div>
                                @if($buyer['address'] !== '')
                                    <div>{{ $buyer['address'] }}</div>
                                @endif
                                @if($buyer['city'] !== '' || $buyer['state'] !== '' || $buyer['pincode'] !== '')
                                    <div>{{ implode(', ', array_filter([$buyer['city'], trim(implode(' - ', array_filter([$buyer['state'], $buyer['pincode']])))])) }}</div>
                                @endif
                                <table class="kv-mini">
                                    <tr><td class="k">GSTIN/UIN</td><td class="sep">:</td><td class="v">{{ $buyer['gstin'] ?: 'URP' }}</td></tr>
                                    @if($buyer['pan'] !== '')
                                        <tr><td class="k">PAN/IT No</td><td class="sep">:</td><td class="v">{{ $buyer['pan'] }}</td></tr>
                                    @endif
                                    <tr><td class="k">State Name</td><td class="sep">:</td><td class="v">{{ $buyer['state'] ?: '—' }}@if($buyer['state_code']), Code : {{ $buyer['state_code'] }}@endif</td></tr>
                                    <tr><td class="k">Place of Supply</td><td class="sep">:</td><td class="v">{{ $consignee['state'] ?: ($buyer['state'] ?: '—') }}</td></tr>
                                    @if($buyer['contact_person'] !== '')
                                        <tr><td class="k">Contact person</td><td class="sep">:</td><td class="v">{{ $buyer['contact_person'] }}</td></tr>
                                    @endif
                                    @if($buyer['phone'] !== '')
                                        <tr><td class="k">Contact</td><td class="sep">:</td><td class="v">{{ $buyer['phone'] }}</td></tr>
                                    @endif
                                    @if($buyer['email'] !== '')
                                        <tr><td class="k">E-Mail</td><td class="sep">:</td><td class="v">{{ $buyer['email'] }}</td></tr>
                                    @endif
                                </table>
                            </div>
                        </td>

                        <!-- Right Column: Debit Note & Reference Grid -->
                        <td>
                            <table class="meta-grid">
                                <tr>
                                    <td>
                                        <div class="meta-label-sm">Debit Note No.</div>
                                        <div class="meta-val-sm">{{ $debitNote->debit_note_no }}</div>
                                    </td>
                                    <td class="no-right">
                                        <div class="meta-label-sm">Dated</div>
                                        <div class="meta-val-sm">{{ $debitNote->debit_note_date?->format('j-M-y') ?? '—' }}</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="meta-label-sm">Reason</div>
                                        <div class="meta-val-sm" style="font-weight: 500;">{{ ucfirst(str_replace('_', ' ', $debitNote->reason)) }}</div>
                                    </td>
                                    <td class="no-right">
                                        <div class="meta-label-sm">Mode/Terms of Payment</div>
                                        <div class="meta-val-sm">{{ $invoice?->payment_terms ?: ($debitNote->supplier?->credit_days ? $debitNote->supplier->credit_days . ' Days' : '') }}</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="meta-label-sm">Original Invoice No. &amp; Date.</div>
                                        <div class="meta-val-sm">
                                            @if($invoice)
                                                {{ $invoice->invoice_no }}@if($invoice->invoice_date) dt. {{ $invoice->invoice_date->format('j-M-y') }}@endif
                                            @endif
                                        </div>
                                    </td>
                                    <td class="no-right">
                                        <div class="meta-label-sm">Other References</div>
                                        <div class="meta-val-sm" style="font-weight: 500;">{{ $invoice?->other_references ?: ($invoice?->supplier_invoice_no ?: '') }}</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="meta-label-sm">Buyer's Order No.</div>
                                        <div class="meta-val-sm" style="font-weight: 500;">{{ $invoice?->order_nos ?: '' }}</div>
                                    </td>
                                    <td class="no-right">
                                        <div class="meta-label-sm">Dated</div>
                                        <div class="meta-val-sm" style="font-weight: 500;">{{ $invoice?->order_nos && $invoice?->invoice_date ? $invoice->invoice_date->format('j-M-y') : '' }}</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="meta-label-sm">Dispatch Doc No.</div>
                                        <div class="meta-val-sm" style="font-weight: 500;">{{ $invoice?->material_dispatch_date?->format('j-M-y') ?: '' }}</div>
                                    </td>
                                    <td class="no-right">
                                        <div class="meta-label-sm">Dated</div>
                                        <div class="meta-val-sm" style="font-weight: 500;">{{ $invoice?->material_dispatch_date?->format('j-M-y') ?: '' }}</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="meta-label-sm">Dispatched through</div>
                                        <div class="meta-val-sm" style="font-weight: 500;">{{ $invoice?->dispatched_through ?: '' }}</div>
                                    </td>
                                    <td class="no-right">
                                        <div class="meta-label-sm">Destination</div>
                                        <div class="meta-val-sm" style="font-weight: 500;">{{ $consignee['city'] ?: ($consignee['state'] ?: '') }}</div>
                                    </td>
                                </tr>
                                <tr class="last">
                                    <td colspan="2" class="no-right" style="min-height: 44px;">
                                        <div class="meta-label-sm">Terms of Delivery</div>
                                        <div class="meta-val-sm" style="font-weight: 500;">{{ $debitNote->terms_and_conditions ?: ($invoice?->terms_of_delivery ?: ($debitNote->notes ?: '')) }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Product / Item Details Table -->
        <tr>
            <td style="padding: 0;">
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 4%;">Sl<br>No.</th>
                            <th style="width: 34%;">Description of Goods</th>
                            <th style="width: 10%;">HSN/SAC</th>
                            <th style="width: 12%;">Part No.</th>
                            <th style="width: 10%;">Quantity</th>
                            <th style="width: 10%;">Rate</th>
                            <th style="width: 5%;">per</th>
                            <th style="width: 5%;">Disc. %</th>
                            <th style="width: 10%;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lines as $line)
                            <tr class="item-row">
                                <td class="text-center">{{ $line['sr_no'] }}</td>
                                <td class="text-left">
                                    <strong>{{ $line['description'] }}</strong>
                                    @if($line['sub_description'] !== '')
                                        <div style="font-size: 8.5px; color: #475569;">{{ $line['sub_description'] }}</div>
                                    @endif
                                </td>
                                <td class="text-center">{{ $line['hsn_code'] }}</td>
                                <td class="text-center">{{ $line['part_no'] }}</td>
                                <td class="text-right font-bold">{{ rtrim(rtrim(number_format($line['quantity'], 4, '.', ''), '0'), '.') }} {{ $line['unit'] }}</td>
                                <td class="text-right">{{ number_format($line['rate'], 2) }}</td>
                                <td class="text-center">{{ $line['unit'] }}</td>
                                <td class="text-right">{{ $line['discount_percent'] > 0 ? number_format($line['discount_percent'], 2) . '%' : '' }}</td>
                                <td class="text-right font-bold">{{ number_format($line['taxable_amount'], 2) }}</td>
                            </tr>
                        @endforeach

                        <!-- Subtotal & Tax Rows -->
                        <tr class="tax-summary-row subtotal-line">
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="text-right amount-cell">{{ number_format($subtotal, 2) }}</td>
                        </tr>
                        @if($isIntra)
                            <tr class="tax-summary-row">
                                <td></td>
                                <td class="text-right"><strong><em>CGST</em></strong></td>
                                <td></td><td></td><td></td><td></td><td></td><td></td>
                                <td class="text-right font-bold">{{ number_format($cgstTotal, 2) }}</td>
                            </tr>
                            <tr class="tax-summary-row">
                                <td></td>
                                <td class="text-right"><strong><em>SGST</em></strong></td>
                                <td></td><td></td><td></td><td></td><td></td><td></td>
                                <td class="text-right font-bold">{{ number_format($sgstTotal, 2) }}</td>
                            </tr>
                        @else
                            <tr class="tax-summary-row">
                                <td></td>
                                <td class="text-right"><strong><em>IGST</em></strong></td>
                                <td></td><td></td><td></td><td></td><td></td><td></td>
                                <td class="text-right font-bold">{{ number_format($igstTotal, 2) }}</td>
                            </tr>
                        @endif
                        @if(abs($roundOff) > 0)
                            <tr class="tax-summary-row">
                                <td></td>
                                <td class="text-right"><strong><em>ROUND OFF</em></strong></td>
                                <td></td><td></td><td></td><td></td><td></td><td></td>
                                <td class="text-right font-bold">{{ number_format($roundOff, 2) }}</td>
                            </tr>
                        @endif

                        <!-- Total Row -->
                        <tr class="total-row">
                            <td></td>
                            <td class="text-right">Total</td>
                            <td></td>
                            <td></td>
                            <td class="text-right">{{ rtrim(rtrim(number_format($totalQty, 4, '.', ''), '0'), '.') }} {{ $totalQtyUnit }}</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="text-right">? {{ number_format($grandTotal, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>

        <!-- Amount in Words -->
        <tr>
            <td style="padding: 0;">
                <table class="words-bar">
                    <tr>
                        <td style="width: 80%;">
                            <div style="font-size: 9px; color: #334155;">Amount Chargeable (in words)</div>
                            <div style="font-size: 10px; font-weight: 700; margin-top: 1px;">{{ $amountInWords }}</div>
                        </td>
                        <td class="text-right" style="width: 20%; vertical-align: top; font-size: 9px; font-style: italic;">E. &amp; O.E</td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Tax Breakdown Table -->
        <tr>
            <td style="padding: 0;">
                <table class="tax-breakdown-table">
                    <thead>
                        @if($isIntra)
                            <tr>
                                <th rowspan="2" style="width: 22%;">Taxable<br>Value</th>
                                <th colspan="2" style="width: 28%;">CGST</th>
                                <th colspan="2" style="width: 28%;">SGST/UTGST</th>
                                <th rowspan="2" style="width: 22%;">Total<br>Tax Amount</th>
                            </tr>
                            <tr>
                                <th style="width: 11%;">Rate</th>
                                <th style="width: 17%;">Amount</th>
                                <th style="width: 11%;">Rate</th>
                                <th style="width: 17%;">Amount</th>
                            </tr>
                        @else
                            <tr>
                                <th rowspan="2" style="width: 30%;">Taxable<br>Value</th>
                                <th colspan="2" style="width: 40%;">IGST</th>
                                <th rowspan="2" style="width: 30%;">Total<br>Tax Amount</th>
                            </tr>
                            <tr>
                                <th style="width: 16%;">Rate</th>
                                <th style="width: 24%;">Amount</th>
                            </tr>
                        @endif
                    </thead>
                    <tbody>
                        @forelse($gstGroups as $grp)
                            <tr>
                                <td class="text-right">{{ number_format($grp['taxable_value'], 2) }}</td>
                                @if($isIntra)
                                    <td class="text-right">{{ rtrim(rtrim(number_format($grp['cgst_rate'], 2, '.', ''), '0'), '.') }}%</td>
                                    <td class="text-right">{{ number_format($grp['cgst_amount'], 2) }}</td>
                                    <td class="text-right">{{ rtrim(rtrim(number_format($grp['sgst_rate'], 2, '.', ''), '0'), '.') }}%</td>
                                    <td class="text-right">{{ number_format($grp['sgst_amount'], 2) }}</td>
                                @else
                                    <td class="text-right">{{ rtrim(rtrim(number_format($grp['igst_rate'], 2, '.', ''), '0'), '.') }}%</td>
                                    <td class="text-right">{{ number_format($grp['igst_amount'], 2) }}</td>
                                @endif
                                <td class="text-right">{{ number_format($grp['total_tax'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-right">{{ number_format($subtotal, 2) }}</td>
                                @if($isIntra)
                                    <td class="text-right">0%</td>
                                    <td class="text-right">{{ number_format($cgstTotal, 2) }}</td>
                                    <td class="text-right">0%</td>
                                    <td class="text-right">{{ number_format($sgstTotal, 2) }}</td>
                                @else
                                    <td class="text-right">0%</td>
                                    <td class="text-right">{{ number_format($igstTotal, 2) }}</td>
                                @endif
                                <td class="text-right">{{ number_format($taxAmount, 2) }}</td>
                            </tr>
                        @endforelse
                        <tr class="font-bold">
                            <td class="text-right">Total: &nbsp; {{ number_format($subtotal, 2) }}</td>
                            @if($isIntra)
                                <td></td>
                                <td class="text-right">{{ number_format($cgstTotal, 2) }}</td>
                                <td></td>
                                <td class="text-right">{{ number_format($sgstTotal, 2) }}</td>
                            @else
                                <td></td>
                                <td class="text-right">{{ number_format($igstTotal, 2) }}</td>
                            @endif
                            <td class="text-right">{{ number_format($taxAmount, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>

        <!-- Tax Amount in Words -->
        <tr>
            <td style="padding: 4px 7px; border-bottom: 1px solid #111827;">
                Tax Amount (in words) : <strong>{{ $taxAmountInWords }}</strong>
            </td>
        </tr>

        <!-- PAN, Bank Details, Authorised Signatory -->
        <tr>
            <td style="padding: 0;">
                <table class="footer-split">
                    <tr>
                        <td style="width: 46%; vertical-align: middle;">
                            <table class="kv-mini">
                                <tr>
                                    <td class="k" style="width: 38%;">Company's PAN</td>
                                    <td class="sep">:</td>
                                    <td class="v font-bold">{{ $company?->pan ?: '—' }}</td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 54%; padding: 0;">
                            <div style="padding: 5px 7px;">
                                <div style="font-size: 9.5px; color: #334155;">Company's Bank Details</div>
                                <table class="kv-mini">
                                    <tr><td class="k">A/c Holder's Name</td><td class="sep">:</td><td class="v font-bold">{{ $accHolder ?: '—' }}</td></tr>
                                    <tr><td class="k">Bank Name</td><td class="sep">:</td><td class="v font-bold">{{ $company?->bank_name ?: '—' }}</td></tr>
                                    <tr><td class="k">A/c No.</td><td class="sep">:</td><td class="v font-bold">{{ $company?->bank_account_no ?: '—' }}</td></tr>
                                    <tr><td class="k">Branch &amp; IFS Code</td><td class="sep">:</td><td class="v font-bold">{{ $branchIfsc ?: '—' }}</td></tr>
                                    <tr><td class="k">SWIFT Code</td><td class="sep">:</td><td class="v">{{ $company?->swift_code ?: '' }}</td></tr>
                                </table>
                            </div>
                            <div class="sign-box">
                                <div style="font-size: 9.5px; font-weight: 700;">for {{ $companyName }}</div>
                                @if($signatureUrl)
                                    <div style="margin: 4px 0;">
                                        <img src="{{ $signatureUrl }}" alt="Authorised Signature" style="max-height: 36px; object-fit: contain;">
                                    </div>
                                @else
                                    <div style="height: 28px;"></div>
                                @endif
                                <div style="font-size: 9.5px;">Authorised Signatory</div>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="comp-gen-note">This is a Computer Generated Document</div>
</div>
@endforeach

@if(! $isPdf && $autoPrint)
<script>
    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 250);
    });
</script>
@endif
</body>
</html>
