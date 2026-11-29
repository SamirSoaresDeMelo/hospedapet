<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Message;
use App\Notifications\MessageReceived;
use App\Services\BookingNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * RF-25: the parties of a booking talk on its page.
 */
class MessageController extends Controller
{
    public function store(Request $request, Booking $booking, BookingNotifier $notifier): RedirectResponse
    {
        Gate::authorize('create', [Message::class, $booking]);

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $booking->messages()->create(['author_id' => $request->user()->id, 'body' => trim($data['body'])]);
        $notifier->notify($booking, new MessageReceived($booking), $booking->isHost($request->user()) ? 'pet_owner' : 'host');

        return redirect()->to(route('bookings.show', $booking).'#messages')->with('success', __('messages.sent'));
    }
}
