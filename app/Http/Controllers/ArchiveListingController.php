<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\ListingService;
use App\Support\ListingEditorResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ArchiveListingController extends Controller
{
    /**
     * An archived listing can no longer be edited, so the host goes back to the list.
     */
    public function __invoke(Request $request, Listing $listing, ListingService $listings): JsonResponse|RedirectResponse
    {
        Gate::authorize('manage', $listing);

        $listings->archive($listing);

        return ListingEditorResponse::make($request, $listing, __('listings.status_actions.archived'), redirect: route('listings.index'));
    }
}
