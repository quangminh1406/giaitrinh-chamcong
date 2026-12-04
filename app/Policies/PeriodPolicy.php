<?php

namespace App\Policies;

use App\Models\Period;
use App\Models\User;

class PeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isHrOrAdmin();
    }

    public function view(User $user, Period $period): bool
    {
        if ($user->isHrOrAdmin()) {
            return true;
        }

        if ($period->status === Period::STATUS_DRAFT) {
            return false;
        }

        $ids = $user->accessibleRestaurantIds() ?? [];
        if (empty($ids)) {
            return false;
        }

        return $period->periodRestaurants()->whereIn('restaurant_id', $ids)->exists();
    }

    public function manage(User $user): bool
    {
        return $user->isHrOrAdmin();
    }
}
