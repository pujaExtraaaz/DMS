<?php

namespace Tally\Http\Requests;

use Tally\Context\WorkspaceContext;
use Tally\Inventory\StockTransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = app(WorkspaceContext::class);

        return $context->company() !== null
            && $context->branch() !== null
            && $context->financialYear() !== null;
    }

    protected function prepareForValidation(): void
    {
        $lines = [];

        foreach ($this->input('lines', []) as $line) {
            if (! is_array($line)) {
                continue;
            }

            $direction = ($line['direction'] ?? 'increase') === 'decrease' ? 'decrease' : 'increase';

            if (($line['side'] ?? '') === 'source') {
                $direction = 'decrease';
            }

            if (($line['side'] ?? '') === 'destination') {
                $direction = 'increase';
            }

            $returnQty = trim((string) ($line['return_quantity'] ?? $line['quantity'] ?? ''));

            $lines[] = [
                'product_id' => ($line['product_id'] ?? '') !== '' ? $line['product_id'] : null,
                'godown_id' => ($line['godown_id'] ?? '') !== '' ? $line['godown_id'] : null,
                'uom_id' => ($line['uom_id'] ?? '') !== '' ? $line['uom_id'] : null,
                'quantity' => $returnQty,
                'return_quantity' => $returnQty,
                'accepted_quantity' => trim((string) ($line['accepted_quantity'] ?? '')),
                'damaged_quantity' => trim((string) ($line['damaged_quantity'] ?? '')),
                'item_condition' => trim((string) ($line['item_condition'] ?? '')),
                'stock_disposition' => trim((string) ($line['stock_disposition'] ?? '')),
                'remarks' => trim((string) ($line['remarks'] ?? '')),
                'rate' => trim((string) ($line['rate'] ?? '')),
                'direction' => $direction,
                'batch_number' => trim((string) ($line['batch_number'] ?? '')),
                'manufactured_on' => ($line['manufactured_on'] ?? '') !== '' ? $line['manufactured_on'] : null,
                'expires_on' => ($line['expires_on'] ?? '') !== '' ? $line['expires_on'] : null,
                'serial_number' => trim((string) ($line['serial_number'] ?? '')),
            ];
        }

        $this->merge([
            'narration' => trim((string) $this->input('narration')),
            'voucher_number' => trim((string) $this->input('voucher_number')),
            'party_id' => $this->input('party_id') ?: null,
            'party_name' => trim((string) $this->input('party_name')),
            'rejection_reason' => trim((string) $this->input('rejection_reason')),
            'return_reference_no' => trim((string) $this->input('return_reference_no')),
            'original_sales_invoice_no' => trim((string) $this->input('original_sales_invoice_no')),
            'original_delivery_challan_no' => trim((string) $this->input('original_delivery_challan_no')),
            'original_purchase_invoice_no' => trim((string) $this->input('original_purchase_invoice_no')),
            'original_receipt_note_no' => trim((string) $this->input('original_receipt_note_no')),
            'original_rejection_in_no' => trim((string) $this->input('original_rejection_in_no')),
            'action' => in_array($this->input('action'), ['draft', 'post'], true) ? $this->input('action') : 'post',
            'source_godown_id' => $this->input('source_godown_id') ?: null,
            'destination_godown_id' => $this->input('destination_godown_id') ?: null,
            'lines' => $lines,
            'attachment' => $this->file('attachment'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $transfer = $this->type() === StockTransactionType::Transfer;
        $rejection = in_array($this->type(), [StockTransactionType::RejectionIn, StockTransactionType::RejectionOut], true);
        $rejectionIn = $this->type() === StockTransactionType::RejectionIn;

        return [
            'transaction_date' => ['required', 'date'],
            'narration' => ['nullable', 'string', 'max:1000'],
            'voucher_number' => ['nullable', 'string', 'max:60'],
            'action' => ['nullable', Rule::in(['draft', 'post'])],
            'party_id' => [$rejection ? 'required' : 'nullable', 'integer'],
            'party_name' => ['nullable', 'string', 'max:255'],
            'rejection_reason' => [$rejection ? 'required' : 'nullable', 'string', 'max:255'],
            'return_reference_no' => ['nullable', 'string', 'max:80'],
            'original_sales_invoice_no' => ['nullable', 'string', 'max:80'],
            'original_delivery_challan_no' => ['nullable', 'string', 'max:80'],
            'original_purchase_invoice_no' => ['nullable', 'string', 'max:80'],
            'original_receipt_note_no' => ['nullable', 'string', 'max:80'],
            'original_rejection_in_no' => ['nullable', 'string', 'max:80'],
            'attachment' => ['nullable', 'file', 'max:5120'],
            'source_godown_id' => [$transfer ? 'required' : 'nullable', 'integer'],
            'destination_godown_id' => [$transfer ? 'required' : 'nullable', 'integer', 'different:source_godown_id'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.product_id' => ['nullable', 'integer'],
            'lines.*.godown_id' => ['nullable', 'integer'],
            'lines.*.uom_id' => ['nullable', 'integer'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.return_quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.accepted_quantity' => [$rejectionIn ? 'nullable' : 'nullable', 'numeric', 'min:0'],
            'lines.*.damaged_quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.item_condition' => ['nullable', 'string', 'max:40'],
            'lines.*.stock_disposition' => ['nullable', Rule::in(['return_to_saleable', 'hold_as_rejected', 'scrap'])],
            'lines.*.remarks' => ['nullable', 'string', 'max:500'],
            'lines.*.rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.direction' => ['nullable', Rule::in(['increase', 'decrease'])],
            'lines.*.batch_number' => ['nullable', 'string', 'max:40'],
            'lines.*.manufactured_on' => ['nullable', 'date'],
            'lines.*.expires_on' => ['nullable', 'date'],
            'lines.*.serial_number' => ['nullable', 'string', 'max:60'],
            'lines.*.side' => ['nullable', Rule::in(['source', 'destination'])],
        ];
    }

    private function type(): StockTransactionType
    {
        $name = (string) $this->route()?->getName();

        foreach (StockTransactionType::cases() as $type) {
            if (preg_match('/(?:^|\.)stock\.'.preg_quote($type->value, '/').'\./', $name) === 1) {
                return $type;
            }
        }

        return StockTransactionType::In;
    }
}
