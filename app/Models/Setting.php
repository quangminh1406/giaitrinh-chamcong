<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const CREATED_AT = null;
    public const CACHE_KEY = 'shift.settings.all';

    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'description',
        'updated_by',
        'updated_at',
    ];

    /**
     * Doc tat ca cau hinh tu cache (TTL 10 phut) de giam truy van lap lai.
     *
     * @return array<string, array{value: ?string, type: string}>
     */
    public static function allCached(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), static function (): array {
            $map = [];
            foreach (static::query()->get(['key', 'value', 'type']) as $row) {
                $map[$row->key] = [
                    'value' => $row->value,
                    'type' => (string) $row->type,
                ];
            }

            return $map;
        });
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();
        if (!array_key_exists($key, $all)) {
            return $default;
        }

        $entry = $all[$key];

        return match ($entry['type']) {
            'int', 'integer' => (int) $entry['value'],
            'bool', 'boolean' => filter_var($entry['value'], FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode((string) $entry['value'], true) ?? $default,
            default => $entry['value'],
        };
    }

    public static function setValue(string $key, mixed $value, string $type = 'string', string $group = 'general', ?string $description = null, ?int $userId = null): void
    {
        $stored = $type === 'json' ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;

        static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $stored,
                'type' => $type,
                'group' => $group,
                'description' => $description,
                'updated_by' => $userId,
                'updated_at' => now(),
            ]
        );

        static::clearCache();
    }
}
