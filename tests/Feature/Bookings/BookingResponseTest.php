<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(9, 0));
});

function requestedBooking(array $attributes = []): Booking
{
    return Booking::factory()->withPets()->create([
        'starts_at' => '2026-12-10 10:00',
        'ends_at' => '2026-12-13 10:00',
        'response_due_at' => '2026-12-03 09:00',
        'price_cents' => 47250,
        'base_amount_cents' => 45000,
        ...$attributes,
    ]);
}

it('accepts a request and gives the pet owner 24 hours to pay (RF-15, RN-12)', function () {
    $booking = requestedBooking();

    $this->actingAs($booking->host)
        ->post(route('bookings.accept', $booking))
        ->assertRedirect(route('bookings.show', $booking))
        ->assertSessionHas('success', __('bookings.done.request_accepted'));

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Accepted)
        ->and($booking->payment_due_at->format('Y-m-d H:i'))->toBe('2026-12-02 09:00')
        ->and($booking->events()->latest('id')->first()->actor_id)->toBe($booking->host_id);
});

it('ends the payment deadline at the check in when it comes first (RN-12)', function () {
    $booking = requestedBooking(['starts_at' => '2026-12-01 20:00', 'ends_at' => '2026-12-02 20:00', 'response_due_at' => '2026-12-01 20:00']);

    $this->actingAs($booking->host)->post(route('bookings.accept', $booking));

    expect($booking->refresh()->payment_due_at->format('Y-m-d H:i'))->toBe('2026-12-01 20:00');
});

it('declines a request with an optional reason', function (?string $reason) {
    $booking = requestedBooking();

    $this->actingAs($booking->host)
        ->post(route('bookings.decline', $booking), ['reason' => $reason])
        ->assertSessionHas('success', __('bookings.done.request_declined'));

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Declined)
        ->and($booking->events()->latest('id')->first()->reason)->toBe($reason);
})->with(['with a reason' => ['Estarei viajando'], 'without a reason' => [null]]);

it('refuses an answer after the deadline (RN-11)', function (string $action) {
    $booking = requestedBooking();
    $this->travelTo(now()->setDate(2026, 12, 3)->setTime(9, 0));

    $this->actingAs($booking->host)
        ->post(route("bookings.{$action}", $booking))
        ->assertRedirect(route('bookings.show', $booking))
        ->assertSessionHasErrors(['rule' => __('bookings.invalid_action')]);

    expect($booking->refresh()->status)->toBe(BookingStatus::Requested);
})->with(['accept', 'decline']);

it('answers only open requests', function (BookingStatus $status) {
    $booking = requestedBooking(['status' => $status]);

    $this->actingAs($booking->host)
        ->post(route('bookings.accept', $booking))
        ->assertSessionHasErrors('rule');

    expect($booking->refresh()->status)->toBe($status);
})->with([BookingStatus::Accepted, BookingStatus::Cancelled, BookingStatus::Declined]);

it('lets only the host answer', function (Closure $user) {
    $booking = requestedBooking();

    $this->actingAs($user($booking))->post(route('bookings.accept', $booking))->assertForbidden();

    expect($booking->refresh()->status)->toBe(BookingStatus::Requested);
})->with([
    'pet owner' => [fn (Booking $booking) => $booking->petOwner],
    'stranger' => [fn () => User::factory()->create()],
]);

it('shows the answer buttons only to the host of an open request', function () {
    $booking = requestedBooking();

    $this->actingAs($booking->host)->get(route('bookings.show', $booking))->assertSee(__('bookings.answer.accept'));
    $this->actingAs($booking->petOwner)->get(route('bookings.show', $booking))->assertDontSee(__('bookings.answer.accept'));
});
