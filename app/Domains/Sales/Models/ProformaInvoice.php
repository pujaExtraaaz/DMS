<?php

namespace App\Domains\Sales\Models;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\PartyAddress;
use App\Domains\Organization\Models\Company;
use App\Models\User;
use App\Support\DocumentExporter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProformaInvoice extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ISSUED = 'issued';
    public const STATUS_CONVERTED = 'converted';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'company_id',
        'proforma_no',
        'customer_id',
        'salesperson_id',
        'invoice_date',
        'valid_until',
        'price_type',
        'tax_type',
        'status',
        'subtotal',
        'taxable_amount',
        'discount_amount',
        'universal_discount_type',
        'universal_discount_value',
        'item_discount_total',
        'tax_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'round_off',
        'grand_total',
        'customer_gstin',
        'customer_pan',
        'place_of_supply_state',
        'delivery_state',
        'billing_address_id',
        'shipping_address_id',
        'billing_address',
        'shipping_address',
        'reference_no',
        'order_no',
        'other_references',
        'payment_terms',
        'credit_days',
        'terms_of_delivery',
        'terms_and_conditions',
        'notes',
        'converted_invoice_id',
        'converted_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'valid_until' => 'date',
            'converted_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'universal_discount_value' => 'decimal:2',
            'item_discount_total' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'round_off' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'credit_days' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function salesperson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'salesperson_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProformaInvoiceItem::class)->orderBy('id');
    }

    public function convertedInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'converted_invoice_id');
    }

    public function billingAddress(): BelongsTo
    {
        return $this->belongsTo(PartyAddress::class, 'billing_address_id');
    }

    public function shippingAddress(): BelongsTo
    {
        return $this->belongsTo(PartyAddress::class, 'shipping_address_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function canEdit(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_ISSUED], true);
    }

    public function canConvert(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_ISSUED], true)
            && empty($this->converted_invoice_id);
    }

    public function canCancel(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_ISSUED], true);
    }

    public function amountInWords(): string
    {
        return DocumentExporter::numberToIndianWords((float) $this->grand_total);
    }
}
