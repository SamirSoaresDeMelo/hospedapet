<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUnavailablePeriodRequest;
use App\Models\Listing;
use App\Models\UnavailablePeriod;
use App\Services\ListingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * RF-10: the calendar of periods the host does not accept pets.
 */
class UnavailablePeriodController extends Controller
{
    public function store(StoreUnavailablePeriodRequest $request, Listing $listing, ListingService $listings): RedirectResponse
    {
        $listings->blockPeriod(
            $listing,
            CarbonImmutable::parse($request->validated('starts_at')),
            CarbonImmutable::parse($request->validated('ends_at')),
        );

        return redirect()->route('listings.edit', $listing)->with('success', __('listings.unavailability.added'));
    }

    /**
     * Freeing a period never affects a booking, so it needs no check besides the ownership.
     */
    public function destroy(Listing $listing, UnavailablePeriod $unavailablePeriod): RedirectResponse
    {
        Gate::authorize('manage', $listing);

        $unavailablePeriod->delete();

        return redirect()->route('listings.edit', $listing)->with('success', __('listings.unavailability.removed'));
    }
}
