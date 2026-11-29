<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        return view('bookings.index', [
            'bookings' => Booking::query()
                ->involving($request->user())
                ->with(['listing', 'petOwner', 'host'])
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);

        return view('bookings.show', [
            'booking' => $booking->load(['listing', 'petOwner', 'host', 'pets', 'events.actor', 'walletEntries']),
        ]);
    }
}
