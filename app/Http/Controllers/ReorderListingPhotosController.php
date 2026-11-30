<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderListingPhotosRequest;
use App\Models\Listing;
use App\Services\ListingService;
use App\Support\ListingEditorResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ReorderListingPhotosController extends Controller
{
    public function __invoke(ReorderListingPhotosRequest $request, Listing $listing, ListingService $listings): JsonResponse|RedirectResponse
    {
        $listings->reorderPhotos($listing, $request->validated('photos'));

        return ListingEditorResponse::make($request, $listing, __('listings.photo_manager.reordered'), ['data']);
    }
}
