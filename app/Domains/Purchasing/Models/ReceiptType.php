<?php

namespace App\Domains\Purchasing\Models;

use App\Support\NameCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ReceiptType extends Model
{
    protected $fillable = [
        'code',
        'name',
        'is_system',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function setNameAttribute($value): void
    {
        $this->attributes['name'] = filled($value) ? NameCase::format(trim((string) $value)) : null;
    }

    /**
     * @return array<int, array{code: string, name: string}>
     */
    public static function defaults(): array
    {
        return [
            ['code' => ReceiptNote::TYPE_PURCHASE, 'name' => 'Purchase Receipt'],
            ['code' => ReceiptNote::TYPE_DEMO, 'name' => 'Demo / Testing Stock'],
            ['code' => ReceiptNote::TYPE_SAMPLE, 'name' => 'Sample Stock'],
            ['code' => ReceiptNote::TYPE_TEMPORARY, 'name' => 'Temporary Stock'],
            ['code' => ReceiptNote::TYPE_CUSTOMER_RETURN, 'name' => 'Customer Return'],
            ['code' => ReceiptNote::TYPE_OTHER, 'name' => 'Other'],
        ];
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public static function optionsForSelect(): array
    {
        if (! Schema::hasTable('receipt_types')) {
            return self::defaults();
        }

        $rows = self::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['code', 'name']);

        if ($rows->isEmpty()) {
            return self::defaults();
        }

        return $rows->map(fn (self $row) => [
            'code' => (string) $row->code,
            'name' => (string) $row->name,
        ])->values()->all();
    }

    /**
     * @return list<string>
     */
    public static function allowedCodes(): array
    {
        return collect(self::optionsForSelect())
            ->pluck('code')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public static function makeCodeFromName(string $name): string
    {
        $base = Str::slug($name, '_');
        $base = preg_replace('/[^a-z0-9_]+/', '', (string) $base) ?: 'custom';
        $base = Str::limit($base, 50, '');

        $code = $base;
        $i = 2;
        while (self::query()->where('code', $code)->exists()) {
            $suffix = '_'.$i;
            $code = Str::limit($base, 50 - strlen($suffix), '').$suffix;
            $i++;
        }

        return $code;
    }

    public static function labelFor(?string $code): string
    {
        $code = (string) ($code ?: ReceiptNote::TYPE_PURCHASE);

        foreach (self::optionsForSelect() as $option) {
            if ($option['code'] === $code) {
                return $option['name'];
            }
        }

        return ucfirst(str_replace('_', ' ', $code));
    }
}
