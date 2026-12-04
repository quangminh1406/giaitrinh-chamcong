<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ShiftCode extends Model
{
    use HasFactory;

    public const ACTIVE_CACHE_KEY = 'shift.codes.active';

    protected $fillable = [
        'code',
        'label',
        'sort_order',
        'is_active',
        'auto_created',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'auto_created' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static fn () => Cache::forget(self::ACTIVE_CACHE_KEY));
        static::deleted(static fn () => Cache::forget(self::ACTIVE_CACHE_KEY));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('code');
    }

    /**
     * Danh sach ma ca dang hoat dong co cache (tu dong xoa khi Admin/HR cap nhat).
     *
     * @return Collection<int, ShiftCode>
     */
    public static function activeCached(): Collection
    {
        return Cache::remember(
            self::ACTIVE_CACHE_KEY,
            now()->addMinutes(10),
            static fn (): Collection => static::query()->active()->get(['id', 'code', 'label', 'sort_order'])
        );
    }
}
