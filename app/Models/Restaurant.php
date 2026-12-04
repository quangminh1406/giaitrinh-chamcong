<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Restaurant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'restaurant_user')
            ->withPivot('created_at');
    }

    public function periodRestaurants(): HasMany
    {
        return $this->hasMany(PeriodRestaurant::class);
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

        return $query->whereIn('restaurants.id', empty($ids) ? [-1] : $ids);
    }
}
