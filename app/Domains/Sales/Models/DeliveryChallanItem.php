<?php

namespace App\Domains\Sales\Models;

use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Purchasing\Models\ReceiptNoteItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryChallanItem extends Model
{
    protected $fillable = [
        'delivery_challan_id',
        'product_id',
        'sku',
        'receipt_note_item_id',
        'uom_id',
        'quantity',
        'qty_returned',
        'description',
        'serial_numbers',
        'condition',
        'line_remarks',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'qty_returned' => 'decimal:4',
            'serial_numbers' => 'array',
        ];
    }

    public function deliveryChallan(): BelongsTo
    {
        return $this->belongsTo(DeliveryChallan::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(Uom::class);
    }

    public function receiptNoteItem(): BelongsTo
    {
        return $this->belongsTo(ReceiptNoteItem::class);
    }

    public function getOutstandingQtyAttribute(): float
    {
        return max(0, (float) $this->quantity - (float) $this->qty_returned);
    }
}
