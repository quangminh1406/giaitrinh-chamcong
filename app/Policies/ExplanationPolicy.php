<?php

namespace App\Policies;

use App\Models\Explanation;
use App\Models\User;

class ExplanationPolicy
{
    public function view(User $user, Explanation $explanation): bool
    {
        if ($user->isHrOrAdmin()) {
            return true;
        }

        $restaurantId = (int) ($explanation->shiftRecord?->restaurant_id ?? 0);

        return $restaurantId > 0 && $user->canAccessRestaurant($restaurantId);
    }

    public function create(User $user): bool
    {
        return $user->isRestaurant();
    }

    public function withdraw(User $user, Explanation $explanation): bool
    {
        if (!$user->isRestaurant()) {
            return false;
        }

        return $this->view($user, $explanation)
            && $explanation->status === Explanation::STATUS_PENDING;
    }

    public function resubmit(User $user, Explanation $explanation): bool
    {
        if (!$user->isRestaurant()) {
            return false;
        }

        return $this->view($user, $explanation)
            && in_array($explanation->status, [Explanation::STATUS_REJECTED, Explanation::STATUS_EXPIRED], true);
    }
}
