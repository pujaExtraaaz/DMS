<?php

namespace App\Domains\Sales\Models;

use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Master\Models\Customer;
use App\Domains\Order\Models\Order;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Purchasing\Models\ReceiptNote;
use App\Models\User;
use App\Support\Traits\HasUppercaseNames;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class DeliveryChallan extends Model
{
    use HasUppercaseNames;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_DISPATCHED = 'dispatched';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_PARTIALLY_RETURNED = 'partially_returned';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_DEMO = 'demo';
    public const TYPE_SAMPLE = 'sample';
    public const TYPE_TEMPORARY = 'temporary';
    public const TYPE_RETURN_TO_DISTRIBUTOR = 'return_to_distributor';
    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'challan_no',
        'company_id',
        'branch_id',
        'customer_id',
        'supplier_id',
        'order_id',
        'invoice_id',
        'reference_receipt_note_id',
        'reference_ticket',
        'warehouse_id',
        'challan_date',
        'status',
        'challan_type',
        'party_type',
        'purpose',
        'expected_return_date',
        'vehicle_no',
        'transporter_name',
        'lr_no',
        'shipping_address',
        'notes',
        'issued_by',
        'acknowledged_by',
        'contact_person',
        'contact_mobile',
        'created_by',
        'dispatched_at',
    ];

    protected function casts(): array
    {
        return [
            'challan_date' => 'date',
            'expected_return_date' => 'date',
            'dispatched_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'supplier_id')->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function referenceReceiptNote(): BelongsTo
    {
        return $this->belongsTo(ReceiptNote::class, 'reference_receipt_note_id');
    }

    public function customerReturnReceipts(): HasMany
    {
        return $this->hasMany(ReceiptNote::class, 'reference_delivery_challan_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryChallanItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function inventoryMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isDispatched(): bool
    {
        return in_array($this->status, [
            self::STATUS_DISPATCHED,
            self::STATUS_DELIVERED,
            self::STATUS_PARTIALLY_RETURNED,
            self::STATUS_RETURNED,
        ], true);
    }

    public function isReturnToDistributor(): bool
    {
        return $this->challan_type === self::TYPE_RETURN_TO_DISTRIBUTOR;
    }

    public function getTotalIssuedQtyAttribute(): float
    {
        return (float) $this->items->sum('quantity');
    }

    public function getTotalReturnedQtyAttribute(): float
    {
        return (float) $this->items->sum('qty_returned');
    }

    public function getOutstandingQtyAttribute(): float
    {
        return max(0, $this->total_issued_qty - $this->total_returned_qty);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_DISPATCHED => 'Issued / Dispatched',
            self::STATUS_DELIVERED => 'Delivered',
            self::STATUS_PARTIALLY_RETURNED => 'Partially Returned',
            self::STATUS_RETURNED => 'Returned',
            self::STATUS_CANCELLED => 'Cancelled',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }
}
