<?php

namespace App\Policies;

use App\Models\Restaurant;
use App\Models\User;

class RestaurantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isHrOrAdmin();
    }

    public function view(User $user, Restaurant $restaurant): bool
    {
        return $user->canAccessRestaurant((int) $restaurant->id);
    }

    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }
}
