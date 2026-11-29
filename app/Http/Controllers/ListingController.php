<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveListingRequest;
use App\Models\Listing;
use App\Services\ListingService;
use App\Support\ListingPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ListingController extends Controller
{
    /**
     * The host's own listings, archived ones included (RN-02).
     */
    public function index(Request $request): View
    {
        return view('listings.index', [
            'listings' => $request->user()->listings()->with('photos')->latest('id')->get(),
        ]);
    }

    /**
     * RF-13: the public page. A listing that is not published answers 404 to anyone but the host,
     * so its existence is not revealed.
     */
    public function show(Request $request, Listing $listing): View
    {
        abort_unless(Gate::allows('view', $listing), 404);

        $page = ListingPage::from($listing);

        // RN-01: the host does not book the own listing. The period chosen in the search goes along.
        $page['book_url'] = (int) $listing->user_id === $request->user()?->id
            ? null
            : route('bookings.request.create', ['listing' => $listing, ...$request->only(['starts_at', 'ends_at'])]);

        return view('listings.show', ['listing' => $page]);
    }

    public function create(): View
    {
        return view('listings.form', ['listing' => new Listing]);
    }

    /**
     * The listing is saved as a draft; photos are added on the edit page before publishing.
     */
    public function store(SaveListingRequest $request, ListingService $listings): RedirectResponse
    {
        $listing = $listings->create($request->user(), $request->validated());

        return redirect()->route('listings.edit', $listing)->with('success', __('listings.manage.created'));
    }

    public function edit(Listing $listing): View
    {
        Gate::authorize('manage', $listing);

        return view('listings.form', ['listing' => $listing]);
    }

    public function update(SaveListingRequest $request, Listing $listing, ListingService $listings): RedirectResponse
    {
        $listings->update($listing, $request->validated());

        return redirect()->route('listings.edit', $listing)->with('success', __('listings.manage.updated'));
    }
}
