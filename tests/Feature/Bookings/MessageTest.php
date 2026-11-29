<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Message;
use App\Models\User;

it('lets both parties exchange messages on the booking (RF-25)', function () {
    $booking = Booking::factory()->status(BookingStatus::Requested)->withPets()->create();

    $this->actingAs($booking->petOwner)
        ->post(route('bookings.messages.store', $booking), ['body' => '  O Thor toma remédio às 8h.  '])
        ->assertRedirect(route('bookings.show', $booking).'#messages');
    $this->actingAs($booking->host)
        ->post(route('bookings.messages.store', $booking), ['body' => 'Combinado, pode deixar!']);

    expect($booking->messages()->get()->map->only(['author_id', 'body'])->all())->toBe([
        ['author_id' => $booking->pet_owner_id, 'body' => 'O Thor toma remédio às 8h.'],
        ['author_id' => $booking->host_id, 'body' => 'Combinado, pode deixar!'],
    ]);

    $this->get(route('bookings.show', $booking))
        ->assertSeeInOrder(['O Thor toma remédio às 8h.', 'Combinado, pode deixar!']);
});

it('marks as read the messages of the other party when the booking is opened', function () {
    $booking = Booking::factory()->withPets()->create();
    $fromOwner = Message::factory()->for($booking)->create();
    $fromHost = Message::factory()->for($booking)->fromHost()->create();

    $this->actingAs($booking->host)->get(route('bookings.show', $booking))->assertOk();

    expect($fromOwner->refresh()->read_at)->not->toBeNull()
        ->and($fromHost->refresh()->read_at)->toBeNull();
});

it('keeps the messages of a booking between its two parties (RNF-04)', function () {
    $booking = Booking::factory()->withPets()->create();
    Message::factory()->for($booking)->create(['body' => 'Mensagem particular']);
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->post(route('bookings.messages.store', $booking), ['body' => 'Oi'])->assertForbidden();
    $this->actingAs($stranger)->get(route('bookings.show', $booking))->assertForbidden();

    expect($booking->messages()->count())->toBe(1);
});

it('refuses an empty or too long message', function (string $body) {
    $booking = Booking::factory()->withPets()->create();

    $this->actingAs($booking->petOwner)
        ->post(route('bookings.messages.store', $booking), ['body' => $body])
        ->assertSessionHasErrors('body');

    expect($booking->messages()->count())->toBe(0);
})->with([
    'empty' => [''],
    'longer than 2000 characters' => [str_repeat('a', 2001)],
]);
