<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateListingRatesRequest;
use App\Models\Listing;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;

class UpdateListingRatesController extends Controller
{
    public function __invoke(UpdateListingRatesRequest $request, Listing $listing, ListingService $listings): RedirectResponse
    {
        $listings->updateRates($listing, $request->rates());

        return redirect()->route('listings.edit', $listing)->with('success', __('listings.rate_manager.saved'));
    }
}
