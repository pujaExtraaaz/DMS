<?php

namespace App\Domains\Organization\Models;

use App\Support\Traits\HasUppercaseNames;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use HasUppercaseNames, SoftDeletes;

    public const DEFAULT_WAREHOUSE_TYPES = [
        'Main Warehouse',
        'Transit',
        'Cold Storage',
        'Bonded',
        'Returns',
    ];

    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'code',
        'warehouse_type',
        'address',
        'address_line_2',
        'city',
        'state',
        'country',
        'pincode',
        'contact_person',
        'contact_phone',
        'is_default',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Warehouse $warehouse) {
            if (blank($warehouse->code)) {
                $warehouse->code = \App\Support\CodeGenerator::forWarehouse($warehouse->company_id ? (int) $warehouse->company_id : null);
            }
        });
    }

    public function getNameAttribute($value): string
    {
        if ($this->trashed()) {
            return str_contains($value ?? '', '(Archived)') ? (string) $value : "{$value} (Archived)";
        }

        return (string) $value;
    }

    public function getDisplayNameAttribute(): string
    {
        $rawName = $this->getRawOriginal('name') ?? $this->attributes['name'] ?? '';

        return $this->trashed() ? "{$rawName} (Archived)" : (string) $rawName;
    }

    public function getIsArchivedAttribute(): bool
    {
        return $this->trashed();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class)->withTrashed();
    }

    public function canBeDeleted(): bool
    {
        return $this->getDeleteBlockReason() === null;
    }

    public function getDeleteBlockReason(): ?string
    {
        $blocked = $this->getDeleteDependencies();

        return $blocked['message'] ?? null;
    }

    /**
     * Ordered cleanup steps required before this warehouse can be deleted.
     *
     * @return array{message: string, steps: list<array<string, mixed>>}|null
     */
    public function getDeleteDependencies(): ?array
    {
        $steps = [];
        $stepNo = 1;
        $label = $this->getRawOriginal('name') ?: $this->name;
        $schema = \Illuminate\Support\Facades\Schema::class;
        $db = \Illuminate\Support\Facades\DB::class;

        $addStep = function (
            string $title,
            string $why,
            string $how,
            array $items = [],
            ?string $link = null,
            ?string $linkLabel = null
        ) use (&$steps, &$stepNo) {
            $steps[] = [
                'step' => $stepNo++,
                'title' => $title,
                'why' => $why,
                'how' => $how,
                'items' => $items,
                'link' => $link,
                'link_label' => $linkLabel,
            ];
        };

        if ($schema::hasTable('stock_levels')) {
            $stockRows = $db::table('stock_levels')
                ->where('warehouse_id', $this->id)
                ->where('quantity', '!=', 0)
                ->orderByDesc('id')
                ->limit(8)
                ->get(['id', 'product_id', 'quantity']);
            $stockCount = $db::table('stock_levels')
                ->where('warehouse_id', $this->id)
                ->where('quantity', '!=', 0)
                ->count();
            if ($stockCount > 0) {
                $items = $stockRows->map(function ($row) {
                    return [
                        'label' => 'Product #'.$row->product_id.' · Qty '.$row->quantity,
                        'url' => \Illuminate\Support\Facades\Route::has('reports.stock-ledger')
                            ? route('reports.stock-ledger', ['warehouse_id' => $this->id, 'product_id' => $row->product_id])
                            : null,
                    ];
                })->values()->all();
                if ($stockCount > count($items)) {
                    $items[] = ['label' => '+'.($stockCount - count($items)).' more stock row(s)', 'url' => null];
                }
                $addStep(
                    'Clear stock balances',
                    $stockCount.' stock '.($stockCount === 1 ? 'row still has' : 'rows still have').' non-zero quantity in this warehouse.',
                    'Transfer or adjust stock to zero for this warehouse, then try Delete again.',
                    $items,
                    \Illuminate\Support\Facades\Route::has('reports.stock-ledger') ? route('reports.stock-ledger', ['warehouse_id' => $this->id]) : null,
                    'Open Stock Ledger'
                );
            }
        }

        if ($schema::hasTable('product_opening_stocks')) {
            $count = $db::table('product_opening_stocks')->where('warehouse_id', $this->id)->count();
            if ($count > 0) {
                $rows = $db::table('product_opening_stocks')->where('warehouse_id', $this->id)->orderByDesc('id')->limit(6)->get(['product_id']);
                $items = $rows->map(fn ($row) => [
                    'label' => 'Opening stock · Product #'.$row->product_id,
                    'url' => \Illuminate\Support\Facades\Route::has('masters.products.edit')
                        ? route('masters.products.edit', $row->product_id)
                        : null,
                ])->values()->all();
                if ($count > count($items)) {
                    $items[] = ['label' => '+'.($count - count($items)).' more opening stock row(s)', 'url' => null];
                }
                $addStep(
                    'Remove product opening stock rows',
                    $count.' product opening stock '.($count === 1 ? 'row uses' : 'rows use').' this warehouse.',
                    'Edit each product and clear opening stock for this warehouse.',
                    $items,
                    \Illuminate\Support\Facades\Route::has('masters.products.index') ? route('masters.products.index') : null,
                    'Open Products'
                );
            }
        }

        if ($schema::hasTable('purchase_orders')) {
            $count = $db::table('purchase_orders')->where('warehouse_id', $this->id)->count();
            if ($count > 0) {
                $rows = $db::table('purchase_orders')->where('warehouse_id', $this->id)->orderByDesc('id')->limit(6)->get(['id', 'po_number']);
                $items = $rows->map(function ($row) {
                    $no = $row->po_number ?? ('PO-'.$row->id);

                    return [
                        'label' => $no,
                        'url' => \Illuminate\Support\Facades\Route::has('purchasing.orders.show')
                            ? route('purchasing.orders.show', $row->id)
                            : null,
                    ];
                })->values()->all();
                if ($count > count($items)) {
                    $items[] = ['label' => '+'.($count - count($items)).' more purchase order(s)', 'url' => null];
                }
                $addStep(
                    'Reassign or delete purchase orders',
                    $count.' purchase '.($count === 1 ? 'order references' : 'orders reference').' this warehouse.',
                    'Open each purchase order and change the warehouse, or delete unused drafts.',
                    $items,
                    \Illuminate\Support\Facades\Route::has('purchasing.orders.index') ? route('purchasing.orders.index') : null,
                    'Open Purchase Orders'
                );
            }
        }

        if ($schema::hasTable('purchase_invoices')) {
            $count = $db::table('purchase_invoices')->where('warehouse_id', $this->id)->count();
            if ($count > 0) {
                $rows = $db::table('purchase_invoices')->where('warehouse_id', $this->id)->orderByDesc('id')->limit(6)->get(['id', 'invoice_no']);
                $items = $rows->map(function ($row) {
                    $no = $row->invoice_no ?? ('PI-'.$row->id);

                    return [
                        'label' => $no,
                        'url' => \Illuminate\Support\Facades\Route::has('purchasing.invoices.show')
                            ? route('purchasing.invoices.show', $row->id)
                            : null,
                    ];
                })->values()->all();
                if ($count > count($items)) {
                    $items[] = ['label' => '+'.($count - count($items)).' more purchase invoice(s)', 'url' => null];
                }
                $addStep(
                    'Reassign or delete purchase invoices',
                    $count.' purchase '.($count === 1 ? 'invoice references' : 'invoices reference').' this warehouse.',
                    'Change warehouse on each invoice or remove unused drafts before deleting this warehouse.',
                    $items,
                    \Illuminate\Support\Facades\Route::has('purchasing.invoices.index') ? route('purchasing.invoices.index') : null,
                    'Open Purchase Invoices'
                );
            }
        }

        if ($schema::hasTable('orders')) {
            $count = $db::table('orders')->where('warehouse_id', $this->id)->count();
            if ($count > 0) {
                $rows = $db::table('orders')->where('warehouse_id', $this->id)->orderByDesc('id')->limit(6)->get(['id', 'order_no']);
                $items = $rows->map(fn ($row) => [
                    'label' => $row->order_no ?: ('SO-'.$row->id),
                    'url' => \Illuminate\Support\Facades\Route::has('orders.show')
                        ? route('orders.show', $row->id)
                        : null,
                ])->values()->all();
                if ($count > count($items)) {
                    $items[] = ['label' => '+'.($count - count($items)).' more sales order(s)', 'url' => null];
                }
                $addStep(
                    'Reassign sales orders',
                    $count.' sales '.($count === 1 ? 'order references' : 'orders reference').' this warehouse.',
                    'Edit each order and pick a different warehouse.',
                    $items,
                    \Illuminate\Support\Facades\Route::has('orders.index') ? route('orders.index') : null,
                    'Open Sales Orders'
                );
            }
        }

        if ($schema::hasTable('stock_transfers')) {
            $count = $db::table('stock_transfers')
                ->where(function ($q) {
                    $q->where('from_warehouse_id', $this->id)
                        ->orWhere('to_warehouse_id', $this->id);
                })
                ->count();
            if ($count > 0) {
                $addStep(
                    'Clear stock transfers',
                    $count.' stock '.($count === 1 ? 'transfer uses' : 'transfers use').' this warehouse as source or destination.',
                    'Delete unused transfer drafts or complete/reassign transfers that reference this warehouse.',
                    [],
                    \Illuminate\Support\Facades\Route::has('inventory.transfers.index')
                        ? route('inventory.transfers.index')
                        : null,
                    'Open Stock Transfers'
                );
            }
        }

        if ($schema::hasTable('stock_movements')) {
            $count = $db::table('stock_movements')->where('warehouse_id', $this->id)->count();
            if ($count > 0) {
                $addStep(
                    'Resolve stock movements',
                    $count.' stock '.($count === 1 ? 'movement references' : 'movements reference').' this warehouse.',
                    'Stock movements preserve history. Move activity to another warehouse where possible, or keep this warehouse archived if history must remain.',
                    [],
                    \Illuminate\Support\Facades\Route::has('reports.stock-ledger')
                        ? route('reports.stock-ledger', ['warehouse_id' => $this->id])
                        : null,
                    'Open Stock Ledger'
                );
            }
        }

        if ($steps === []) {
            return null;
        }

        return [
            'message' => 'Cannot delete '.$label.' yet. Clear the dependencies below in order, then try Delete again.',
            'steps' => $steps,
        ];
    }
}
