<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    public function view(User $user, Room $room): bool
    {
        return $user->canAccessProperty($room->property);
    }

    public function update(User $user, Room $room): bool
    {
        return $user->isOwner() && $user->canAccessProperty($room->property);
    }

    public function delete(User $user, Room $room): bool
    {
        return $user->isOwner() && $user->canAccessProperty($room->property);
    }
}
