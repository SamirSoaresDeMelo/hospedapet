<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(9, 0));
    $this->owner = User::factory()->create();
});

function panelBooking(User $owner, BookingStatus $status, array $attributes = []): Booking
{
    return Booking::factory()->status($status)->withPets()->create([
        'pet_owner_id' => $owner->id,
        'starts_at' => '2026-12-10 10:00',
        'ends_at' => '2026-12-13 10:00',
        'price_cents' => 47250,
        'base_amount_cents' => 45000,
        ...$attributes,
    ]);
}

it('filters the panel by status (RF-23)', function () {
    $requested = panelBooking($this->owner, BookingStatus::Requested);
    $confirmed = panelBooking($this->owner, BookingStatus::Confirmed);

    $this->actingAs($this->owner)->get(route('bookings.index', ['status' => 'confirmed']))
        ->assertOk()
        ->assertSee(route('bookings.show', $confirmed))
        ->assertDontSee(route('bookings.show', $requested));

    $this->get(route('bookings.index', ['status' => 'unknown']))
        ->assertSee(route('bookings.show', $confirmed))
        ->assertSee(route('bookings.show', $requested));
});

it('highlights the deadline of the user in the panel (RF-23)', function () {
    $toPay = panelBooking($this->owner, BookingStatus::Accepted, ['payment_due_at' => '2026-12-02 09:00']);
    $toReturn = panelBooking($this->owner, BookingStatus::Completed, ['starts_at' => '2026-11-25 10:00', 'ends_at' => '2026-11-30 10:00']);
    $toAnswer = panelBooking(User::factory()->create(), BookingStatus::Requested, ['response_due_at' => '2026-12-03 09:00']);

    $this->actingAs($this->owner)->get(route('bookings.index'))
        ->assertSee('Pague até 02/12/2026 09:00')
        ->assertSee('Confirme a devolução até 03/12/2026 10:00');

    $this->actingAs($toAnswer->host)->get(route('bookings.received'))
        ->assertSee('Responda até 03/12/2026 09:00');

    // The other party has nothing to do on these bookings.
    $this->actingAs($toPay->host)->get(route('bookings.received'))->assertDontSee('Pague até');
    $this->actingAs($toReturn->host)->get(route('bookings.received'))->assertDontSee('Confirme a devolução');
});
