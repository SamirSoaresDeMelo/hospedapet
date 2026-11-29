<?php

namespace App\Policies;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    /**
     * RF-13: a published listing is public; the others are seen only by their host.
     */
    public function view(?User $user, Listing $listing): bool
    {
        return $listing->status === ListingStatus::Published || (int) $listing->user_id === $user?->id;
    }

    /**
     * Only the host changes a listing, and an archived one stays as it is (RN-23).
     */
    public function manage(User $user, Listing $listing): bool
    {
        return (int) $listing->user_id === $user->id && $listing->archived_at === null;
    }
}
