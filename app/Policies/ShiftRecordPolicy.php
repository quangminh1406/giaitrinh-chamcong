<?php

namespace App\Policies;

use App\Models\ShiftRecord;
use App\Models\User;

class ShiftRecordPolicy
{
    public function view(User $user, ShiftRecord $record): bool
    {
        return $user->canAccessRestaurant((int) $record->restaurant_id);
    }
}
