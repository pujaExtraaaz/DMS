<?php

namespace App\Domains\Sync\Handlers;

use App\Domains\Inventory\Models\StockLevel;
use App\Domains\Sync\Support\SyncLinks;
use Illuminate\Database\Eloquent\Model;

/** On stock level save, ensure warehouse opening snapshot exists in Books (once). */
class StockLevelSync
{
    public const KEY = 'stock_level';

    /** @var array<int, true> */
    private static array $checkedWarehouses = [];

    public function __construct(private readonly StockOpeningSync $openings) {}

    public function sync(Model $model): void
    {
        if (! $model instanceof StockLevel) {
            return;
        }

        $warehouseId = (int) $model->warehouse_id;
        if ($warehouseId <= 0) {
            return;
        }

        // At most one opening check per warehouse per request.
        if (isset(self::$checkedWarehouses[$warehouseId])) {
            return;
        }
        self::$checkedWarehouses[$warehouseId] = true;

        $model->loadMissing('warehouse');
        $warehouse = $model->warehouse;
        if (! $warehouse) {
            return;
        }

        // Opening already linked — never re-push the full warehouse snapshot on every qty change.
        if (SyncLinks::acctId(StockOpeningSync::KEY, $warehouse)) {
            return;
        }

        $this->openings->pushWarehouse($warehouse);
    }
}
