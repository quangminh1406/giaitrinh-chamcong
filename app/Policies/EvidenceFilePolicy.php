<?php

namespace App\Policies;

use App\Models\EvidenceFile;
use App\Models\User;

class EvidenceFilePolicy
{
    public function view(User $user, EvidenceFile $evidence): bool
    {
        if ($user->isHrOrAdmin()) {
            return true;
        }

        $restaurantId = (int) ($evidence->round?->explanation?->shiftRecord?->restaurant_id ?? 0);

        return $restaurantId > 0 && $user->canAccessRestaurant($restaurantId);
    }
}
