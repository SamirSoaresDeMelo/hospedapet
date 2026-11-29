<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateListingFoodRequest;
use App\Models\Listing;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;

class UpdateListingFoodController extends Controller
{
    public function __invoke(UpdateListingFoodRequest $request, Listing $listing, ListingService $listings): RedirectResponse
    {
        $food = $request->food();
        $listings->updateFood($listing, $food);

        return redirect()->route('listings.edit', $listing)
            ->with('success', __($food === null ? 'listings.food_manager.removed' : 'listings.food_manager.saved'));
    }
}
