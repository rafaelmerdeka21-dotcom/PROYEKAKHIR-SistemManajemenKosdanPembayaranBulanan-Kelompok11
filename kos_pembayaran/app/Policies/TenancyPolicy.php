<?php

namespace App\Policies;

use App\Models\Tenancy;
use App\Models\User;

class TenancyPolicy
{
    public function view(User $user, Tenancy $tenancy): bool
    {
        return $user->canAccessProperty($tenancy->room->property);
    }

    public function update(User $user, Tenancy $tenancy): bool
    {
        return ($user->isOwner() && $user->canAccessProperty($tenancy->room->property))
            || ($user->isStaff() && $user->canAccessProperty($tenancy->room->property));
    }

    public function delete(User $user, Tenancy $tenancy): bool
    {
        return $user->isOwner()
            && $user->canAccessProperty($tenancy->room->property);
    }
}
