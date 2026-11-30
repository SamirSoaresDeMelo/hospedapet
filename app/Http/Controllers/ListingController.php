<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveListingRequest;
use App\Models\Listing;
use App\Services\ListingService;
use App\Support\ListingEditorResponse;
use App\Support\ListingPage;
use App\Support\LocalDateTime;
use Illuminate\Http\JsonResponse;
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

        // RN-01: the host does not book the own listing.
        $page['book_url'] = (int) $listing->user_id === $request->user()?->id ? null : route('bookings.request.create', $listing);

        // The days chosen in the search open marked in the calendar, which sends them to the request.
        $checkIn = LocalDateTime::day($request->query('starts_at'));
        $checkOut = LocalDateTime::day($request->query('ends_at'));

        if ($checkIn !== null && $checkOut !== null && $checkIn < $checkOut && $checkIn >= now()->toDateString()) {
            $page['calendar'] = [...$page['calendar'], 'month' => substr($checkIn, 0, 7), 'check_in' => $checkIn, 'check_out' => $checkOut];
        }

        return view('listings.show', ['listing' => $page]);
    }

    /**
     * The editor of a new listing: only its first step is open until it is saved.
     */
    public function create(): View
    {
        return view('listings.editor', ['listing' => new Listing, 'section' => 'data']);
    }

    /**
     * New listings start as drafts and only reach the search when published (RF-11).
     */
    public function store(SaveListingRequest $request, ListingService $listings): JsonResponse|RedirectResponse
    {
        $listing = $listings->create($request->user(), $request->validated());

        if (! $request->expectsJson()) {
            return redirect()->route('listings.edit', $listing)->with('success', __('listings.manage.created'));
        }

        return response()->json([
            'message' => __('listings.manage.created'),
            'listing' => ListingEditorResponse::summary($listing),
            'edit_url' => route('listings.edit', $listing),
            'section_url' => route('listings.section', [$listing, '__section__']),
            'reload' => ['data', 'publish'],
        ], 201);
    }

    public function edit(Request $request, Listing $listing): View
    {
        Gate::authorize('manage', $listing);

        $section = in_array($request->query('tab'), ListingEditorResponse::SECTIONS, true) ? $request->query('tab') : 'data';

        return view('listings.editor', ['listing' => $listing, 'section' => $section]);
    }

    /**
     * The first step: title and description.
     */
    public function update(SaveListingRequest $request, Listing $listing, ListingService $listings): JsonResponse|RedirectResponse
    {
        $listings->update($listing, $request->validated());

        return ListingEditorResponse::make($request, $listing, __('listings.manage.updated'), ['data']);
    }
}
