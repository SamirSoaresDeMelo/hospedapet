<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ArchiveListingController extends Controller
{
    /**
     * An archived listing can no longer be edited, so the host goes back to the list.
     */
    public function __invoke(Listing $listing, ListingService $listings): RedirectResponse
    {
        Gate::authorize('manage', $listing);

        $listings->archive($listing);

        return redirect()->route('listings.index')->with('success', __('listings.status_actions.archived'));
    }
}
