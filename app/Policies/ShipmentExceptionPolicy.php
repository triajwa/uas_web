<?php

namespace App\Policies;

use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    public function update(User $user, ShipmentException $exception): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR);
    }
}
