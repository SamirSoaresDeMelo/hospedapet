<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUnavailablePeriodRequest;
use App\Models\Listing;
use App\Models\UnavailablePeriod;
use App\Services\ListingService;
use App\Support\ListingEditorResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * RF-10: the calendar of periods the host does not accept pets.
 */
class UnavailablePeriodController extends Controller
{
    public function store(StoreUnavailablePeriodRequest $request, Listing $listing, ListingService $listings): JsonResponse|RedirectResponse
    {
        $listings->blockPeriod(
            $listing,
            CarbonImmutable::parse($request->validated('starts_at')),
            CarbonImmutable::parse($request->validated('ends_at')),
        );

        return ListingEditorResponse::make($request, $listing, __('listings.unavailability.added'), ['availability']);
    }

    /**
     * Freeing a period never affects a booking, so it needs no check besides the ownership.
     */
    public function destroy(Request $request, Listing $listing, UnavailablePeriod $unavailablePeriod): JsonResponse|RedirectResponse
    {
        Gate::authorize('manage', $listing);

        $unavailablePeriod->delete();

        return ListingEditorResponse::make($request, $listing, __('listings.unavailability.removed'), ['availability']);
    }
}
