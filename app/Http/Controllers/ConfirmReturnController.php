<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Services\BookingReleaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * RF-21: the pet owner confirms that the pet came back safely, which releases the payment.
 */
class ConfirmReturnController extends Controller
{
    public function __invoke(Request $request, Booking $booking, BookingReleaseService $releases): RedirectResponse
    {
        Gate::authorize('confirmReturn', $booking);

        try {
            $releases->confirmReturn($booking, $request->user());
        } catch (BusinessRuleException $refusal) {
            return redirect()->route('bookings.show', $booking)->withErrors(['rule' => __($refusal->translationKey)]);
        }

        return redirect()->route('bookings.show', $booking)->with('success', __('bookings.done.returned'));
    }
}
