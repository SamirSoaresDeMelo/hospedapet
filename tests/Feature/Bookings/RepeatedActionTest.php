<?php

use App\Enums\BookingStatus;
use App\Enums\WalletEntryType;
use App\Models\Booking;

/**
 * Going back in the browser to a confirmation page must never repeat an action already taken.
 */
function confirmedForRepeat(BookingStatus $status = BookingStatus::Confirmed, int $startsInHours = 120): Booking
{
    $startsAt = now()->addHours($startsInHours);
    $booking = Booking::factory()->status($status)->withPets(1)->create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addHours(72),
        'base_amount_cents' => 45000,
        'price_cents' => 47250,
        'service_fee_percent' => 5,
    ]);
    $booking->walletEntries()->create(['user_id' => null, 'type' => WalletEntryType::Hold, 'amount_cents' => 47250]);

    return $booking;
}

beforeEach(function () {
    $this->travelTo('2026-12-01 09:00:00');
});

it('asks the browser not to keep a copy of the booking pages', function () {
    $booking = confirmedForRepeat();
    $this->actingAs($booking->petOwner);

    foreach ([route('bookings.index'), route('bookings.show', $booking), route('bookings.cancel.confirm', $booking)] as $page) {
        expect($this->get($page)->assertOk()->headers->get('Cache-Control'))->toContain('no-store');
    }
});

it('takes the user to the booking when going back to a confirmation already used', function () {
    $booking = confirmedForRepeat();
    $confirmation = route('bookings.cancel.confirm', $booking);

    $this->actingAs($booking->petOwner)->from($confirmation)
        ->post(route('bookings.cancel', $booking), ['reason' => 'Mudança de planos'])
        ->assertRedirect(route('bookings.show', $booking));

    // Back button: the page is asked again and no longer offers the cancellation.
    $this->from($confirmation)->get($confirmation)
        ->assertRedirect(route('bookings.show', $booking))
        ->assertSessionHasErrors(['rule' => __('bookings.invalid_action')]);

    // A copy kept by the browser sends the form again: refused, without new entries.
    $this->from($confirmation)->post(route('bookings.cancel', $booking), ['reason' => 'De novo'])
        ->assertRedirect(route('bookings.show', $booking))
        ->assertSessionHasErrors('rule');
    $this->from($confirmation)->followingRedirects()->post(route('bookings.cancel', $booking))
        ->assertOk()
        ->assertSee(__('bookings.invalid_action'))
        ->assertSee('Cancelada');

    expect($booking->walletEntries()->count())->toBe(3)
        ->and($booking->events()->count())->toBe(1);

    $this->get(route('bookings.show', $booking))
        ->assertOk()
        ->assertDontSee(route('bookings.cancel.confirm', $booking));
});

it('does the same for interruptions and withdrawals', function () {
    $running = confirmedForRepeat(BookingStatus::InProgress, -24);
    $this->actingAs($running->petOwner)->post(route('bookings.interrupt', $running));

    $this->from(route('bookings.interrupt.confirm', $running))->get(route('bookings.interrupt.confirm', $running))
        ->assertRedirect(route('bookings.show', $running));
    $this->post(route('bookings.interrupt', $running))->assertRedirect(route('bookings.show', $running));

    $requested = Booking::factory()->status(BookingStatus::Requested)->create();
    $this->actingAs($requested->petOwner)->post(route('bookings.withdraw', $requested));
    $this->post(route('bookings.withdraw', $requested))
        ->assertRedirect(route('bookings.show', $requested))
        ->assertSessionHasErrors('rule');

    expect($running->events()->count())->toBe(1)
        ->and($requested->events()->count())->toBe(1);
});
