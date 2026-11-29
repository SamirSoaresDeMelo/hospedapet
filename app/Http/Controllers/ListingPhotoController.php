<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingPhotoRequest;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ListingPhotoController extends Controller
{
    public function store(StoreListingPhotoRequest $request, Listing $listing, ListingService $listings): RedirectResponse
    {
        $listings->addPhoto($listing, $request->file('photo'));

        return redirect()->route('listings.edit', $listing)->with('success', __('listings.photo_manager.added'));
    }

    /**
     * The route is scoped, so the photo always belongs to the listing.
     */
    public function destroy(Listing $listing, ListingPhoto $photo, ListingService $listings): RedirectResponse
    {
        Gate::authorize('manage', $listing);

        $listings->removePhoto($photo);

        return redirect()->route('listings.edit', $listing)->with('success', __('listings.photo_manager.removed'));
    }
}
