<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Listing;
use App\Services\BookingRequestService;
use App\Services\CapacityService;
use App\Support\ListingPage;
use App\Support\LocalDateTime;
use App\Support\Quote;
use App\Support\QuoteLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * RF-14: the pet owner fills in the request, sees the summary of the amounts and sends it.
 */
class BookingRequestController extends Controller
{
    public function create(Request $request, Listing $listing, CapacityService $capacity): View
    {
        abort_unless(Gate::allows('view', $listing), 404);

        // RN-01: the listing page hides the button from its host.
        abort_if((int) $listing->user_id === $request->user()->id, 403, __('bookings.request.own_listing'));

        return view('bookings.request', [
            'listing' => $listing->load('rates'),
            'page' => ListingPage::from($listing),
            'pets' => $request->user()->pets()->active()->orderBy('name')->get(),
            'summary' => session('booking_summary'),
            // RF-10 and RN-03: the nights the calendar does not offer.
            'blockedNights' => $capacity->unavailableNights($listing),
            // The days chosen on the listing page or in the search come in the query string.
            'startsAt' => is_string($request->query('starts_at')) ? LocalDateTime::fromTyped($request->query('starts_at')) : null,
            'endsAt' => is_string($request->query('ends_at')) ? LocalDateTime::fromTyped($request->query('ends_at')) : null,
        ]);
    }

    /**
     * Checks every rule and shows the amounts, without sending anything. The request page asks for
     * them in the background on every change of the form.
     */
    public function review(StoreBookingRequest $request, Listing $listing, BookingRequestService $requests): JsonResponse|RedirectResponse
    {
        abort_unless(Gate::allows('view', $listing), 404);

        $quote = $requests->quote($listing, $request->user(), $request->toData());

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('bookings.partials.request-summary', ['summary' => $this->summary($quote)])->render(),
            ]);
        }

        return redirect()->route('bookings.request.create', $listing)
            ->withInput()
            ->with('booking_summary', $this->summary($quote));
    }

    public function store(StoreBookingRequest $request, Listing $listing, BookingRequestService $requests): RedirectResponse
    {
        abort_unless(Gate::allows('view', $listing), 404);

        $booking = $requests->request($listing, $request->user(), $request->toData());

        return redirect()->route('bookings.show', $booking)->with('success', __('bookings.request.sent'));
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Quote $quote): array
    {
        return [
            'nights' => $quote->nights,
            'lines' => array_map(fn (QuoteLine $line): array => [
                'name' => $line->pet->name,
                'rates_cents' => $line->ratesCents(),
                'daily_rate_cents' => $line->dailyRateCents,
                'food_cents' => $line->foodCents(),
            ], $quote->lines),
            'base_cents' => $quote->baseCents(),
            'fee_percent' => $quote->feePercent,
            'fee_cents' => $quote->feeCents(),
            'price_cents' => $quote->priceCents(),
        ];
    }
}
