@php
    $isRejection = in_array($type, [\Tally\Inventory\StockTransactionType::RejectionIn, \Tally\Inventory\StockTransactionType::RejectionOut], true);
    $isIn = $type === \Tally\Inventory\StockTransactionType::RejectionIn;
@endphp
<x-tally::layouts.app :title="$transaction->number">
    <x-tally::shell.page :title="$transaction->number" section="Transactions" :description="$type->label().' · '.$transaction->transaction_date->format('d M Y')">
        <x-slot:actions>
            @if ($transaction->isPosted())
                <form method="POST" action="{{ tally_route($type->routeName('cancel'), $transaction) }}" onsubmit="return confirm('Cancel this stock transaction?');">
                    @csrf
                    <button class="btn" type="submit">Cancel</button>
                </form>
            @endif
            <a class="btn" href="{{ tally_route($type->routeName('index')) }}">Back</a>
        </x-slot:actions>
        @if ($errors->any())
            <p class="flash is-error" role="alert">{{ $errors->first() }}</p>
        @endif
        <div class="form-grid">
            <p><span class="muted">Voucher No</span><br>{{ $transaction->number }}</p>
            <p><span class="muted">Status</span><br>{{ $transaction->status->label() }}</p>
            <p><span class="muted">Date</span><br>{{ $transaction->transaction_date->format('d-m-Y') }}</p>
            <p><span class="muted">Branch</span><br>{{ $transaction->branch->name ?? '—' }}</p>
            @if ($isRejection)
                <p><span class="muted">{{ $isIn ? 'Customer / Party' : 'Supplier / Party' }}</span><br>{{ $transaction->party_name ?: ('#'.$transaction->party_id) }}</p>
                <p><span class="muted">Rejection Reason</span><br>{{ $transaction->rejection_reason ?: '—' }}</p>
                <p><span class="muted">Return Ref</span><br>{{ $transaction->return_reference_no ?: '—' }}</p>
                @if($isIn)
                    <p><span class="muted">Sales Invoice</span><br>{{ $transaction->original_sales_invoice_no ?: '—' }}</p>
                    <p><span class="muted">Delivery Challan</span><br>{{ $transaction->original_delivery_challan_no ?: '—' }}</p>
                @else
                    <p><span class="muted">Purchase Invoice</span><br>{{ $transaction->original_purchase_invoice_no ?: '—' }}</p>
                    <p><span class="muted">Receipt Note / GRN</span><br>{{ $transaction->original_receipt_note_no ?: '—' }}</p>
                    <p><span class="muted">Rejection In</span><br>{{ $transaction->original_rejection_in_no ?: '—' }}</p>
                @endif
                @if($transaction->attachment_path)
                    <p><span class="muted">Attachment</span><br>
                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($transaction->attachment_path) }}" target="_blank" rel="noopener">View</a>
                    </p>
                @endif
            @endif
            @if ($transaction->sourceGodown)
                <p><span class="muted">From</span><br>{{ $transaction->sourceGodown->name }}</p>
                <p><span class="muted">To</span><br>{{ $transaction->destinationGodown->name ?? '—' }}</p>
            @endif
            <p class="span-2"><span class="muted">Narration</span><br>{{ $transaction->narration ?: '—' }}</p>
        </div>
        <div class="table-wrap" style="overflow-x:auto">
            <table class="data">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Godown</th>
                        <th class="money">{{ $isRejection ? 'Return Qty' : 'Quantity' }}</th>
                        @if($isIn)
                            <th class="money">Accepted</th>
                            <th class="money">Damaged</th>
                            <th>Condition</th>
                            <th>Disposition</th>
                        @elseif($isRejection)
                            <th>Condition</th>
                        @endif
                        <th class="money">Rate</th>
                        <th class="money">Value</th>
                        @if($isRejection)<th>Remarks</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaction->lines as $line)
                        <tr>
                            <td>{{ $line->product->name ?? '—' }}</td>
                            <td>{{ $line->godown->name ?? '—' }}</td>
                            <td class="money">{{ rtrim(rtrim((string) ($line->return_quantity ?? $line->quantity), '0'), '.') }}</td>
                            @if($isIn)
                                <td class="money">{{ rtrim(rtrim((string) ($line->accepted_quantity ?? '0'), '0'), '.') }}</td>
                                <td class="money">{{ rtrim(rtrim((string) ($line->damaged_quantity ?? '0'), '0'), '.') }}</td>
                                <td>{{ $line->item_condition ? str_replace('_', ' ', ucfirst($line->item_condition)) : '—' }}</td>
                                <td>{{ $line->stock_disposition ? str_replace('_', ' ', ucfirst($line->stock_disposition)) : '—' }}</td>
                            @elseif($isRejection)
                                <td>{{ $line->item_condition ? str_replace('_', ' ', ucfirst($line->item_condition)) : '—' }}</td>
                            @endif
                            <td class="money">{{ $line->rate }}</td>
                            <td class="money">{{ $line->value }}</td>
                            @if($isRejection)<td>{{ $line->remarks ?: '—' }}</td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-shell.page>
</x-layouts.app>
