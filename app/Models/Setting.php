<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const CREATED_AT = null;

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

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::query()->find($key);
        if (!$row) {
            return $default;
        }

        return match ($row->type) {
            'int', 'integer' => (int) $row->value,
            'bool', 'boolean' => filter_var($row->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode((string) $row->value, true) ?? $default,
            default => $row->value,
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
    }
}
