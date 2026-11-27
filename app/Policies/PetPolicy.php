<?php

namespace App\Policies;

use App\Models\Pet;
use App\Models\User;

class PetPolicy
{
    public function manage(User $user, Pet $pet): bool
    {
        return (int) $pet->user_id === $user->id && $pet->archived_at === null;
    }
}
