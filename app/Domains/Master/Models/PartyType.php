<?php

namespace App\Domains\Master\Models;

use App\Support\NameCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PartyType extends Model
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
            ['code' => 'supplier', 'name' => 'Supplier'],
            ['code' => 'distributor', 'name' => 'Distributor'],
            ['code' => 'customer', 'name' => 'Customer'],
            ['code' => 'other', 'name' => 'Other'],
        ];
    }

    /**
     * @param  list<string>|null  $preferredCodes
     * @return list<array{code: string, name: string}>
     */
    public static function optionsForSelect(?array $preferredCodes = null): array
    {
        $options = self::allActiveOptions();

        if ($preferredCodes === null) {
            return $options;
        }

        $preferred = collect($preferredCodes)->flip();

        return collect($options)
            ->filter(fn (array $row) => $preferred->has($row['code']) || ! in_array($row['code'], ['supplier', 'distributor', 'customer', 'other'], true))
            ->values()
            ->all();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public static function allActiveOptions(): array
    {
        if (! Schema::hasTable('party_types')) {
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
        return collect(self::allActiveOptions())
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

    public static function quickCreate(string $rawName): array
    {
        $name = NameCase::format(trim($rawName)) ?? '';

        if ($name === '') {
            return [
                'success' => false,
                'status' => 422,
                'message' => 'Party type name is required.',
                'errors' => ['name' => ['Party type name is required.']],
            ];
        }

        if (mb_strlen($name) > 150) {
            return [
                'success' => false,
                'status' => 422,
                'message' => 'Party type name cannot exceed 150 characters.',
                'errors' => ['name' => ['Party type name cannot exceed 150 characters.']],
            ];
        }

        $existing = self::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing) {
            if (! $existing->is_active) {
                $existing->is_active = true;
                $existing->save();
            }

            return [
                'success' => true,
                'status' => 200,
                'message' => 'Party type already exists.',
                'item' => ['code' => $existing->code, 'name' => $existing->name],
            ];
        }

        $type = self::create([
            'code' => self::makeCodeFromName($name),
            'name' => $name,
            'is_system' => false,
            'is_active' => true,
            'sort_order' => 100,
        ]);

        return [
            'success' => true,
            'status' => 201,
            'message' => 'Party type created.',
            'item' => ['code' => $type->code, 'name' => $type->name],
        ];
    }
}
