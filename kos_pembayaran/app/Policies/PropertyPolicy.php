<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    /**
     * Modul 6: Mencegah IDOR (Insecure Direct Object Reference)
     * Pemilik hanya boleh mengakses properti kos miliknya sendiri
     */
    public function view(User $user, Property $property): bool
    {
        return $user->canAccessProperty($property);
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, Property $property): bool
    {
        return $user->isOwner() && (int) $property->user_id === (int) $user->id;
    }

    public function delete(User $user, Property $property): bool
    {
        return $user->isOwner() && (int) $property->user_id === (int) $user->id;
    }
}
