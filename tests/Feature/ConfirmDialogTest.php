<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

it('asks the site confirmation, not the browser one, before signing out', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertOk()
        ->assertSee('id="confirm-dialog-title"', escape: false)
        ->assertSee("\$dispatch('confirm-action'", escape: false)
        ->assertSee(__('layout.confirm.log_out_title'));
});

it('asks the site confirmation before irreversible booking actions', function () {
    $booking = Booking::factory()->status(BookingStatus::Requested)->withPets()->create();

    $this->actingAs($booking->petOwner)->get(route('bookings.show', $booking))
        ->assertSee("\$dispatch('confirm-action', { message: ", escape: false)
        ->assertDontSee('return confirm(', escape: false);
});
