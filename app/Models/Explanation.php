<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Explanation extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_WITHDRAWN = 'withdrawn';
    public const STATUS_EXPIRED = 'expired';

    public const OPEN_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING,
        self::STATUS_REJECTED,
    ];

    protected $fillable = [
        'shift_record_id',
        'status',
        'current_round',
        'requested_code',
        'group_key',
        'hr_internal_note',
        'open_lock_key',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'current_round' => 'integer',
            'open_lock_key' => 'integer',
        ];
    }

    public function shiftRecord(): BelongsTo
    {
        return $this->belongsTo(ShiftRecord::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(ExplanationRound::class)->orderBy('round_no');
    }

    public function latestRound(): HasOne
    {
        return $this->hasOne(ExplanationRound::class)->latestOfMany('round_no');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isHrOrAdmin()) {
            return $query;
        }

        $ids = $user->accessibleRestaurantIds() ?? [];

        return $query->whereHas('shiftRecord', function (Builder $sub) use ($ids) {
            $sub->whereIn('restaurant_id', empty($ids) ? [-1] : $ids);
        });
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Nháp',
            self::STATUS_PENDING => 'Chờ HR duyệt',
            self::STATUS_REJECTED => 'Bị từ chối',
            self::STATUS_APPROVED => 'Đã duyệt',
            self::STATUS_WITHDRAWN => 'Đã rút',
            self::STATUS_EXPIRED => 'Quá hạn',
            default => $this->status,
        };
    }
}
