<?php

namespace App\Http\Controllers;

use App\Enums\ListingStatus;
use App\Http\Requests\SearchListingsRequest;
use App\Models\Listing;
use App\Models\ListingRate;
use App\Services\ListingSearchService;
use App\Support\Money;
use Illuminate\View\View;

/**
 * RF-12: the results with the filters of the Figma "Search Results" frame.
 */
class SearchController extends Controller
{
    public function __invoke(SearchListingsRequest $request, ListingSearchService $search): View
    {
        $city = $request->validated('city');

        return view('search.index', [
            'results' => $search->search($request->validated(), $request->user()),
            'filters' => $request->validated(),
            // The top of the price slider: the highest daily rate with the fee, rounded up to R$ 10.
            'priceCeilingCents' => (int) (ceil(Money::withServiceFee((int) ListingRate::query()
                ->whereHas('listing', fn ($listing) => $listing->where('status', ListingStatus::Published))
                ->max('daily_rate_cents')) / 1000) * 1000) ?: 100000,
            'neighborhoods' => Listing::query()
                ->where('status', ListingStatus::Published)
                ->when($city, fn ($query) => $query->whereLike('city', "%{$city}%"))
                ->distinct()
                ->orderBy('neighborhood')
                ->pluck('neighborhood'),
        ]);
    }
}
