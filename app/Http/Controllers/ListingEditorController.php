<?php

namespace App\Http\Controllers;

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Http\Requests\AddListingPetTypeRequest;
use App\Http\Requests\UpdateListingAddressRequest;
use App\Http\Requests\UpdateListingCapacityRequest;
use App\Http\Requests\UpdateListingPricingRequest;
use App\Models\Listing;
use App\Models\ListingRate;
use App\Services\ListingService;
use App\Support\ListingChecklist;
use App\Support\ListingEditorResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The steps of the listing editor after the first one, each loaded and saved on its own.
 */
class ListingEditorController extends Controller
{
    /**
     * One step of the editor, loaded when its menu item is opened or when a change affects it.
     */
    public function section(Listing $listing, string $section): View
    {
        Gate::authorize('manage', $listing);
        abort_unless(in_array($section, ListingEditorResponse::SECTIONS, true), 404);

        return view("listings.editor.{$section}", [
            'listing' => $listing->load(['photos', 'rates', 'food.compatibilities', 'unavailablePeriods']),
            'checklist' => ListingChecklist::of($listing),
        ]);
    }

    public function address(UpdateListingAddressRequest $request, Listing $listing, ListingService $listings): JsonResponse|RedirectResponse
    {
        $listings->update($listing, $request->validated());

        return ListingEditorResponse::make($request, $listing, __('listings.editor.address_saved'), ['address']);
    }

    public function capacity(UpdateListingCapacityRequest $request, Listing $listing, ListingService $listings): JsonResponse|RedirectResponse
    {
        $listings->update($listing, $request->validated());

        return ListingEditorResponse::make($request, $listing, __('listings.editor.capacity_saved'), ['pets']);
    }

    public function addPetType(AddListingPetTypeRequest $request, Listing $listing, ListingService $listings): JsonResponse|RedirectResponse
    {
        $listings->addPetType($listing, PetSpecies::from($request->validated('species')), PetSize::from($request->validated('size')));

        return ListingEditorResponse::make($request, $listing, __('listings.pets.added'), ['pets', 'pricing']);
    }

    /**
     * The route is scoped, so the rate always belongs to the listing.
     */
    public function removePetType(Request $request, Listing $listing, ListingRate $rate, ListingService $listings): JsonResponse|RedirectResponse
    {
        Gate::authorize('manage', $listing);

        $listings->removePetType($rate);

        return ListingEditorResponse::make($request, $listing, __('listings.pets.removed'), ['pets', 'pricing']);
    }

    /**
     * RF-08 and RF-09: the rates and the food are saved together, or none of them.
     */
    public function pricing(UpdateListingPricingRequest $request, Listing $listing, ListingService $listings): JsonResponse|RedirectResponse
    {
        DB::transaction(function () use ($request, $listing, $listings): void {
            $listings->priceRates($listing, $request->prices());
            $listings->updateFood($listing, $request->food());
        });

        return ListingEditorResponse::make($request, $listing, __('listings.pricing.saved'), ['pricing']);
    }
}
