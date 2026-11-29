<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderListingPhotosRequest;
use App\Models\Listing;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;

class ReorderListingPhotosController extends Controller
{
    public function __invoke(ReorderListingPhotosRequest $request, Listing $listing, ListingService $listings): RedirectResponse
    {
        $listings->reorderPhotos($listing, $request->validated('photos'));

        return redirect()->route('listings.edit', $listing)->with('success', __('listings.photo_manager.reordered'));
    }
}
