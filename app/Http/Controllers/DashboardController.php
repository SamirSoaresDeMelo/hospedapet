<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Starting page after signing in, split by the role the user plays in each booking.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $open = fn (string $role) => Booking::query()
            ->where(Booking::column($role), $user->id)
            ->whereIn('status', BookingStatus::open());

        return view('dashboard', [
            'user' => $user,
            'openRequests' => $open('pet_owner')->count(),
            'openReceived' => $open('host')->count(),
            'interruptionsToAnswer' => $open('pet_owner')
                ->where('status', BookingStatus::InProgress)
                ->whereNotNull('interruption_requested_at')
                ->where('ends_at', '>', now())
                ->count(),
            'pets' => $user->pets()->active()->count(),
        ]);
    }
}
