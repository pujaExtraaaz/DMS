<?php

namespace App\Domains\Sales\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoicePackingSlipBox extends Model
{
    protected $fillable = [
        'packing_slip_id',
        'box_no',
    ];

    protected function casts(): array
    {
        return [
            'box_no' => 'integer',
        ];
    }

    public function packingSlip(): BelongsTo
    {
        return $this->belongsTo(InvoicePackingSlip::class, 'packing_slip_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoicePackingSlipBoxItem::class, 'packing_slip_box_id')->orderBy('id');
    }
}
