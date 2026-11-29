<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PublishListingController extends Controller
{
    public function __invoke(Listing $listing, ListingService $listings): RedirectResponse
    {
        Gate::authorize('manage', $listing);

        $listings->publish($listing);

        return redirect()->route('listings.edit', $listing)->with('success', __('listings.status_actions.published'));
    }
}
