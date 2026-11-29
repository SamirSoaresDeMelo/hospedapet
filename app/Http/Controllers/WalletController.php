<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\WalletEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * RF-24: the simulated wallet. The balance is the sum of the user's entries; there is no
 * withdrawal. Prices still held by the platform are listed apart, as they belong to nobody yet.
 */
class WalletController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $entries = WalletEntry::query()->where('user_id', $user->id);

        return view('wallet.index', [
            'balanceCents' => (int) (clone $entries)->sum('amount_cents'),
            'entries' => $entries->with('booking.listing')->latest('created_at')->latest('id')->paginate(20),
            // RN-18: paid stays whose payment was not released yet.
            'held' => Booking::query()
                ->where(fn ($query) => $query->where('pet_owner_id', $user->id)->orWhere('host_id', $user->id))
                ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::Interrupted])
                ->whereNull('released_at')
                ->whereNotNull('price_cents')
                ->with('listing')
                ->orderBy('starts_at')
                ->get(),
        ]);
    }
}
