<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingCancellationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingCancellationController extends Controller
{
    public function __construct(private readonly BookingCancellationService $cancellations) {}

    public function withdraw(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('withdraw', $booking);

        $this->cancellations->withdraw($booking, $request->user(), $this->reason($request));

        return $this->done($booking, 'withdrawn');
    }

    /**
     * RNF-02: irreversible actions show the amounts before being confirmed.
     */
    public function confirmCancel(Request $request, Booking $booking): View
    {
        Gate::authorize('cancel', $booking);

        return $this->confirmation($booking, 'cancel', $this->cancellations->previewCancellation($booking, $request->user()), route('bookings.cancel', $booking));
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $this->cancellations->cancel($booking, $request->user(), $this->reason($request));

        return $this->done($booking, 'cancelled');
    }

    public function confirmInterrupt(Booking $booking): View
    {
        Gate::authorize('interrupt', $booking);

        return $this->confirmation($booking, 'interrupt', $this->cancellations->previewInterruptionByPetOwner($booking), route('bookings.interrupt', $booking));
    }

    public function interrupt(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('interrupt', $booking);

        $this->cancellations->interruptByPetOwner($booking, $request->user());

        return $this->done($booking, 'interrupted');
    }

    public function requestInterruption(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('requestInterruption', $booking);

        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);

        $this->cancellations->requestInterruption($booking, $request->user(), $data['reason']);

        return $this->done($booking, 'requested');
    }

    public function confirmAccept(Booking $booking): View
    {
        Gate::authorize('interrupt', $booking);

        return $this->confirmation($booking, 'accept', $this->cancellations->previewInterruptionByHost($booking), route('bookings.interruption.accept', $booking));
    }

    public function accept(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('interrupt', $booking);

        $this->cancellations->acceptInterruption($booking, $request->user());

        return $this->done($booking, 'accepted');
    }

    public function refuse(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('interrupt', $booking);

        $this->cancellations->refuseInterruption($booking, $request->user());

        return $this->done($booking, 'refused');
    }

    private function reason(Request $request): ?string
    {
        return $request->validate(['reason' => ['nullable', 'string', 'max:200']])['reason'] ?? null;
    }

    private function confirmation(Booking $booking, string $action, object $shares, string $url): View
    {
        return view('bookings.confirm', [
            'booking' => $booking->load('listing'),
            'action' => $action,
            'shares' => $shares,
            'url' => $url,
        ]);
    }

    private function done(Booking $booking, string $message): RedirectResponse
    {
        return redirect()->route('bookings.show', $booking)->with('success', __("bookings.done.{$message}"));
    }
}
