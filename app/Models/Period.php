<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Period extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_OPEN = 'open';
    public const STATUS_LOCKED = 'locked';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'name',
        'date_from',
        'date_to',
        'status',
        'default_deadline',
        'created_by',
        'locked_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'date_from' => 'date',
            'date_to' => 'date',
            'default_deadline' => 'datetime',
            'locked_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function periodRestaurants(): HasMany
    {
        return $this->hasMany(PeriodRestaurant::class);
    }

    public function importBatches(): HasMany
    {
        return $this->hasMany(ImportBatch::class);
    }

    public function shiftRecords(): HasMany
    {
        return $this->hasMany(ShiftRecord::class);
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isHrOrAdmin()) {
            return $query;
        }

        $ids = $user->accessibleRestaurantIds() ?? [];

        return $query->where('status', '!=', self::STATUS_DRAFT)
            ->whereHas('periodRestaurants', function (Builder $sub) use ($ids) {
                $sub->whereIn('restaurant_id', empty($ids) ? [-1] : $ids);
            });
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Nháp',
            self::STATUS_OPEN => 'Đang mở giải trình',
            self::STATUS_LOCKED => 'Đã khóa',
            self::STATUS_COMPLETED => 'Hoàn tất',
            default => $this->status,
        };
    }
}
