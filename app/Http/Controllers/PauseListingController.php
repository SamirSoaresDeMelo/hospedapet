<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PauseListingController extends Controller
{
    public function __invoke(Listing $listing, ListingService $listings): RedirectResponse
    {
        Gate::authorize('manage', $listing);

        $listings->pause($listing);

        return redirect()->route('listings.edit', $listing)->with('success', __('listings.status_actions.paused'));
    }
}
