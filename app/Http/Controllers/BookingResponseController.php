<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Services\BookingResponseService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * RF-15: the host accepts or declines a request.
 */
class BookingResponseController extends Controller
{
    public function __construct(private readonly BookingResponseService $responses) {}

    public function accept(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('respond', $booking);

        return $this->attempt($booking, 'request_accepted', fn () => $this->responses->accept($booking, $request->user()));
    }

    public function decline(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('respond', $booking);

        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:200']])['reason'] ?? null;

        return $this->attempt($booking, 'request_declined', fn () => $this->responses->decline($booking, $request->user(), $reason));
    }

    /**
     * An answer no longer possible, for example after the deadline, takes the host to the booking
     * with the reason.
     */
    private function attempt(Booking $booking, string $message, Closure $action): RedirectResponse
    {
        try {
            $action();
        } catch (BusinessRuleException $refusal) {
            return redirect()->route('bookings.show', $booking)->withErrors(['rule' => __($refusal->translationKey)]);
        }

        return redirect()->route('bookings.show', $booking)->with('success', __("bookings.done.{$message}"));
    }
}
