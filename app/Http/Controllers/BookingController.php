<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The same account books as a pet owner and receives bookings as a host (RN-01), so each role
 * has its own list.
 */
class BookingController extends Controller
{
    /**
     * Bookings the user asked for, as a pet owner.
     */
    public function index(Request $request): View
    {
        return $this->list($request->user(), 'pet_owner');
    }

    /**
     * Bookings of the user's listings, managed as a host.
     */
    public function received(Request $request): View
    {
        return $this->list($request->user(), 'host');
    }

    public function show(Request $request, Booking $booking): View
    {
        Gate::authorize('view', $booking);

        // RF-25: opening the booking reads the messages of the other party.
        $booking->messages()->where('author_id', '!=', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return view('bookings.show', [
            'booking' => $booking->load(['listing.food', 'petOwner', 'host', 'pets', 'petShop', 'review', 'messages.author', 'events.actor', 'walletEntries']),
            'role' => $booking->roleOf($request->user()),
        ]);
    }

    private function list(User $user, string $role): View
    {
        // RF-23: an optional filter by status; an unknown value shows every booking.
        $status = BookingStatus::tryFrom((string) request()->query('status'));

        // A tab opened in the page asks only for its list (RF-23).
        return view(request()->ajax() ? 'bookings.partials.list' : 'bookings.index', [
            'role' => $role,
            'status' => $status,
            'bookings' => Booking::query()
                ->where(Booking::column($role), $user->id)
                ->when($status, fn ($query) => $query->where('status', $status))
                ->with(['listing', 'petOwner', 'host', 'pets'])
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'counts' => [
                'pet_owner' => Booking::query()->where('pet_owner_id', $user->id)->count(),
                'host' => Booking::query()->where('host_id', $user->id)->count(),
            ],
        ]);
    }
}
