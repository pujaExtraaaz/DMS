<?php

namespace App\Domains\Sales\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoicePackingSlip extends Model
{
    protected $fillable = [
        'invoice_id',
        'box_count',
    ];

    protected function casts(): array
    {
        return [
            'box_count' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function boxes(): HasMany
    {
        return $this->hasMany(InvoicePackingSlipBox::class, 'packing_slip_id')->orderBy('box_no');
    }
}
