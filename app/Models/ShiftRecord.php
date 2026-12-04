<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ShiftRecord extends Model
{
    use HasFactory;

    public const STATUS_OK = 'ok';
    public const STATUS_PENDING = 'pending';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_EXPIRED = 'expired';

    public const SOURCE_NONE = 'none';
    public const SOURCE_EXPLANATION = 'explanation';
    public const SOURCE_HR_DIRECT = 'hr_direct';

    protected $fillable = [
        'period_id',
        'import_batch_id',
        'employee_id',
        'restaurant_id',
        'work_date',
        'original_code',
        'current_code',
        'status',
        'change_source',
        'src_row',
        'src_col',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'src_row' => 'integer',
            'src_col' => 'integer',
            'version' => 'integer',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function explanations(): HasMany
    {
        return $this->hasMany(Explanation::class)->orderByDesc('id');
    }

    public function openExplanation(): HasOne
    {
        return $this->hasOne(Explanation::class)->whereNotNull('open_lock_key');
    }

    public function latestExplanation(): HasOne
    {
        return $this->hasOne(Explanation::class)->latestOfMany('id');
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isHrOrAdmin()) {
            return $query;
        }

        $ids = $user->accessibleRestaurantIds() ?? [];

        return $query->whereIn('shift_records.restaurant_id', empty($ids) ? [-1] : $ids);
    }

    public function isEmptyCell(): bool
    {
        return $this->original_code === null || trim($this->original_code) === '';
    }
}
