<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class PeriodRestaurant extends Model
{
    use HasFactory;

    public const STATUS_NOT_STARTED = 'not_started';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_LOCKED = 'locked';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'period_id',
        'restaurant_id',
        'deadline',
        'status',
        'reminded_2d_at',
        'reminded_1d_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
            'reminded_2d_at' => 'datetime',
            'reminded_1d_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function effectiveDeadline(): ?Carbon
    {
        return $this->deadline ?? $this->period?->default_deadline;
    }
}
