<?php

namespace App\Domains\Sales\Models;

use App\Domains\Master\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoicePackingSlipBoxItem extends Model
{
    protected $fillable = [
        'packing_slip_box_id',
        'invoice_item_id',
        'product_id',
        'product_name',
        'quantity',
        'line_index',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'line_index' => 'integer',
        ];
    }

    public function box(): BelongsTo
    {
        return $this->belongsTo(InvoicePackingSlipBox::class, 'packing_slip_box_id');
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
