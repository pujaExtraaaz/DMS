@php
    $isIn = $type === \Tally\Inventory\StockTransactionType::RejectionIn;
    $isOut = $type === \Tally\Inventory\StockTransactionType::RejectionOut;
    $statusClass = match ($transaction->status->value ?? '') {
        'posted' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'draft' => 'bg-amber-50 text-amber-700 border-amber-200',
        'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
        default => 'bg-slate-50 text-slate-600 border-slate-200',
    };
@endphp

@extends('layouts.dms')
@section('title', $transaction->number)

@section('content')
<div class="space-y-4">
    <x-ui.page-header :title="$transaction->number">
        <x-slot name="actions">
            <x-ui.button variant="secondary" :href="tally_route($type->routeName('index'))">Back</x-ui.button>
            @if ($transaction->isPosted())
                <form method="POST" action="{{ tally_route($type->routeName('cancel'), $transaction) }}"
                      onsubmit="return confirm('Cancel this {{ strtolower($type->label()) }}?');">
                    @csrf
                    <x-ui.button type="submit" variant="secondary">Cancel Voucher</x-ui.button>
                </form>
            @endif
        </x-slot>
    </x-ui.page-header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card>
            <p class="text-xs text-slate-500">Status</p>
            <p class="mt-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $statusClass }}">
                    {{ $transaction->status->label() }}
                </span>
            </p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-slate-500">Date</p>
            <p class="font-medium text-slate-800 mt-1">{{ $transaction->transaction_date->format('d M Y') }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-slate-500">Branch</p>
            <p class="font-medium text-slate-800 mt-1">{{ $transaction->branch->name ?? '—' }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-slate-500">{{ $isIn ? 'Customer / Party' : 'Supplier / Party' }}</p>
            <p class="font-medium text-slate-800 mt-1">{{ $transaction->party_name ?: ('#'.$transaction->party_id) }}</p>
        </x-ui.card>
    </div>

    <x-ui.card>
        <div class="mb-4 pb-3 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-800 tracking-wider">{{ $type->label() }} Details</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
            <div>
                <p class="text-xs text-slate-500">Rejection Reason</p>
                <p class="font-medium text-slate-800 mt-0.5">{{ $transaction->rejection_reason ?: '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-500">Return Reference</p>
                <p class="font-medium text-slate-800 mt-0.5">{{ $transaction->return_reference_no ?: '—' }}</p>
            </div>
            @if($isIn)
                <div>
                    <p class="text-xs text-slate-500">Sales Invoice</p>
                    <p class="font-medium text-slate-800 mt-0.5">{{ $transaction->original_sales_invoice_no ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Delivery Challan</p>
                    <p class="font-medium text-slate-800 mt-0.5">{{ $transaction->original_delivery_challan_no ?: '—' }}</p>
                </div>
            @else
                <div>
                    <p class="text-xs text-slate-500">Purchase Invoice</p>
                    <p class="font-medium text-slate-800 mt-0.5">{{ $transaction->original_purchase_invoice_no ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Receipt Note / GRN</p>
                    <p class="font-medium text-slate-800 mt-0.5">{{ $transaction->original_receipt_note_no ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Rejection In</p>
                    <p class="font-medium text-slate-800 mt-0.5">{{ $transaction->original_rejection_in_no ?: '—' }}</p>
                </div>
            @endif
            @if($transaction->attachment_path)
                <div>
                    <p class="text-xs text-slate-500">Attachment</p>
                    <p class="mt-0.5">
                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($transaction->attachment_path) }}"
                           target="_blank" rel="noopener"
                           class="text-indigo-600 hover:text-indigo-800 font-medium text-sm">View file</a>
                    </p>
                </div>
            @endif
            <div class="md:col-span-2 lg:col-span-3">
                <p class="text-xs text-slate-500">Narration</p>
                <p class="font-medium text-slate-800 mt-0.5">{{ $transaction->narration ?: '—' }}</p>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card>
        <div class="overflow-x-auto border border-slate-200 rounded-lg">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-semibold">Product</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold">Godown</th>
                        <th class="px-3 py-2 text-right text-xs font-semibold">Return Qty</th>
                        @if($isIn)
                            <th class="px-3 py-2 text-right text-xs font-semibold">Accepted</th>
                            <th class="px-3 py-2 text-right text-xs font-semibold">Damaged</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold">Condition</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold">Disposition</th>
                        @else
                            <th class="px-3 py-2 text-left text-xs font-semibold">Condition</th>
                        @endif
                        <th class="px-3 py-2 text-right text-xs font-semibold">Rate</th>
                        <th class="px-3 py-2 text-right text-xs font-semibold">Value</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold">Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($transaction->lines as $line)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-2 text-slate-800">{{ $line->product->name ?? '—' }}</td>
                            <td class="px-3 py-2 text-slate-700">{{ $line->godown->name ?? '—' }}</td>
                            <td class="px-3 py-2 text-right font-mono">{{ rtrim(rtrim((string) ($line->return_quantity ?? $line->quantity), '0'), '.') }}</td>
                            @if($isIn)
                                <td class="px-3 py-2 text-right font-mono">{{ rtrim(rtrim((string) ($line->accepted_quantity ?? '0'), '0'), '.') }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ rtrim(rtrim((string) ($line->damaged_quantity ?? '0'), '0'), '.') }}</td>
                                <td class="px-3 py-2">{{ $line->item_condition ? str_replace('_', ' ', ucfirst($line->item_condition)) : '—' }}</td>
                                <td class="px-3 py-2">{{ $line->stock_disposition ? str_replace('_', ' ', ucfirst($line->stock_disposition)) : '—' }}</td>
                            @else
                                <td class="px-3 py-2">{{ $line->item_condition ? str_replace('_', ' ', ucfirst($line->item_condition)) : '—' }}</td>
                            @endif
                            <td class="px-3 py-2 text-right font-mono">{{ $line->rate }}</td>
                            <td class="px-3 py-2 text-right font-mono font-medium">{{ $line->value }}</td>
                            <td class="px-3 py-2 text-slate-600">{{ $line->remarks ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
@endsection
