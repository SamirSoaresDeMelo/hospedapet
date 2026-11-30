<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingPhotoRequest;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Services\ListingService;
use App\Support\ListingEditorResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ListingPhotoController extends Controller
{
    public function store(StoreListingPhotoRequest $request, Listing $listing, ListingService $listings): JsonResponse|RedirectResponse
    {
        $listings->addPhoto($listing, $request->file('photo'));

        return ListingEditorResponse::make($request, $listing, __('listings.photo_manager.added'), ['data']);
    }

    /**
     * The route is scoped, so the photo always belongs to the listing.
     */
    public function destroy(Request $request, Listing $listing, ListingPhoto $photo, ListingService $listings): JsonResponse|RedirectResponse
    {
        Gate::authorize('manage', $listing);

        $listings->removePhoto($photo);

        return ListingEditorResponse::make($request, $listing, __('listings.photo_manager.removed'), ['data']);
    }
}
