<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\ListingService;
use App\Support\ListingEditorResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PauseListingController extends Controller
{
    public function __invoke(Request $request, Listing $listing, ListingService $listings): JsonResponse|RedirectResponse
    {
        Gate::authorize('manage', $listing);

        $listings->pause($listing);

        return ListingEditorResponse::make($request, $listing, __('listings.status_actions.paused'));
    }
}
