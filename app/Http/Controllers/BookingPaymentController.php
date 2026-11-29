<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Services\BookingPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * RF-17: the pet owner pays an accepted booking (simulated, no money moves).
 */
class BookingPaymentController extends Controller
{
    /**
     * RNF-02: the payment is irreversible, so its amounts are shown before it.
     */
    public function confirm(Request $request, Booking $booking): View|RedirectResponse
    {
        Gate::authorize('pay', $booking);

        if (! $booking->canBePaidBy($request->user())) {
            return redirect()->route('bookings.show', $booking)->withErrors(['rule' => __('bookings.invalid_action')]);
        }

        return view('bookings.pay', ['booking' => $booking->load(['listing', 'pets'])]);
    }

    public function pay(Request $request, Booking $booking, BookingPaymentService $payments): RedirectResponse
    {
        Gate::authorize('pay', $booking);

        try {
            $payments->pay($booking, $request->user());
        } catch (BusinessRuleException $refusal) {
            return redirect()->route('bookings.show', $booking)->withErrors(['rule' => __($refusal->translationKey)]);
        }

        return redirect()->route('bookings.confirmed', $booking);
    }

    /**
     * The summary of a confirmed stay, with the full address now released (RN-22).
     */
    public function confirmed(Request $request, Booking $booking): View|RedirectResponse
    {
        Gate::authorize('pay', $booking);

        if (! $booking->revealsAddress()) {
            return redirect()->route('bookings.show', $booking);
        }

        return view('bookings.confirmed', ['booking' => $booking->load(['listing.photos', 'host', 'pets'])]);
    }
}
