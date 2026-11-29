<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    /**
     * Only the host changes a listing, and an archived one stays as it is (RN-23).
     */
    public function manage(User $user, Listing $listing): bool
    {
        return (int) $listing->user_id === $user->id && $listing->archived_at === null;
    }
}
