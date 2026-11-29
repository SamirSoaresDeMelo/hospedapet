<?php

use App\Enums\BookingStatus;
use App\Enums\WalletEntryType;
use App\Models\Booking;
use App\Models\User;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 13)->setTime(10, 0));
});

/**
 * A paid stay of the ERS example (V = R$ 450,00, P = R$ 472,50) that ended at 13/12/2026 10:00.
 */
function endedBooking(array $attributes = []): Booking
{
    $booking = Booking::factory()->status(BookingStatus::Completed)->withPets()->create([
        'starts_at' => '2026-12-10 10:00',
        'ends_at' => '2026-12-13 10:00',
        'base_amount_cents' => 45000,
        'price_cents' => 47250,
        'service_fee_percent' => 5,
        'refund_cents' => 0,
        'payout_cents' => 45000,
        'fee_cents' => 2250,
        ...$attributes,
    ]);
    $booking->walletEntries()->create(['user_id' => null, 'type' => WalletEntryType::Hold, 'amount_cents' => 47250]);

    return $booking;
}

/**
 * @return array<string, int>
 */
function ledger(Booking $booking): array
{
    return $booking->walletEntries()->get()
        ->groupBy(fn ($entry) => $entry->type->value.':'.($entry->user_id === null ? 'platform' : ($entry->user_id === $booking->host_id ? 'host' : 'pet_owner')))
        ->map(fn ($entries) => (int) $entries->sum('amount_cents'))
        ->sortKeys()
        ->all();
}

it('releases the payment when the pet owner confirms the return (RF-21, RN-18)', function () {
    $booking = endedBooking();

    $this->actingAs($booking->petOwner)
        ->post(route('bookings.return', $booking))
        ->assertRedirect(route('bookings.show', $booking))
        ->assertSessionHas('success', __('bookings.done.returned'));

    $booking->refresh();
    expect($booking->released_at->format('Y-m-d H:i'))->toBe('2026-12-13 10:00')
        ->and($booking->return_presumed)->toBeFalse()
        ->and($booking->status)->toBe(BookingStatus::Completed)
        ->and(ledger($booking))->toBe(['fee:platform' => 2250, 'hold:platform' => 0, 'payout:host' => 45000])
        ->and($booking->events()->latest('id')->first()->actor_id)->toBe($booking->pet_owner_id);
});

it('settles an interrupted stay with the shares recorded at the interruption (RN-15, RN-18)', function () {
    $booking = endedBooking([
        'status' => BookingStatus::Interrupted,
        'interrupted_at' => '2026-12-11 10:00',
        'refund_cents' => 33863,
        'payout_cents' => 12750,
        'fee_cents' => 637,
    ]);

    $this->actingAs($booking->petOwner)->post(route('bookings.return', $booking))->assertSessionHasNoErrors();

    expect(ledger($booking))->toBe(['fee:platform' => 637, 'hold:platform' => 0, 'payout:host' => 12750, 'refund:pet_owner' => 33863]);
});

it('releases the payment automatically 72 hours after the end, as a presumed return (RN-18)', function (string $now, bool $released) {
    $booking = endedBooking();
    $this->travelTo($now);

    $this->artisan('bookings:release-payments')->assertSuccessful();

    $booking->refresh();
    expect($booking->released_at !== null)->toBe($released);
    if ($released) {
        expect($booking->return_presumed)->toBeTrue()
            ->and($booking->events()->latest('id')->first()->actor_id)->toBeNull()
            ->and(ledger($booking))->toBe(['fee:platform' => 2250, 'hold:platform' => 0, 'payout:host' => 45000]);
    }
})->with([
    'one minute before' => ['2026-12-16 09:59', false],
    '72 hours after the end' => ['2026-12-16 10:00', true],
]);

it('counts the 72 hours of an interrupted stay from the interruption (RN-18)', function () {
    $booking = endedBooking(['status' => BookingStatus::Interrupted, 'interrupted_at' => '2026-12-11 10:00']);
    $this->travelTo('2026-12-14 10:00');

    $this->artisan('bookings:release-payments');

    expect($booking->refresh()->released_at)->not->toBeNull();
});

it('gives a stay completed without recorded shares those of a full stay (RN-19)', function () {
    $booking = endedBooking(['refund_cents' => null, 'payout_cents' => null, 'fee_cents' => null]);

    $this->actingAs($booking->petOwner)->post(route('bookings.return', $booking));

    $booking->refresh();
    expect([$booking->refund_cents, $booking->payout_cents, $booking->fee_cents])->toBe([0, 45000, 2250])
        ->and(ledger($booking))->toBe(['fee:platform' => 2250, 'hold:platform' => 0, 'payout:host' => 45000]);
});

it('releases a payment only once', function () {
    $booking = endedBooking();
    $this->actingAs($booking->petOwner)->post(route('bookings.return', $booking));
    $this->travelTo('2026-12-20 10:00');

    $this->post(route('bookings.return', $booking))->assertSessionHasErrors(['rule' => __('bookings.invalid_action')]);
    $this->artisan('bookings:release-payments')->expectsOutput('0 payment(s) released.');

    expect($booking->walletEntries()->count())->toBe(4);
});

it('confirms the return only after the stay ends', function () {
    $booking = endedBooking(['status' => BookingStatus::InProgress]);

    $this->actingAs($booking->petOwner)
        ->post(route('bookings.return', $booking))
        ->assertSessionHasErrors(['rule' => __('bookings.invalid_action')]);

    expect($booking->refresh()->released_at)->toBeNull();
});

it('lets only the pet owner confirm the return', function (Closure $user) {
    $booking = endedBooking();

    $this->actingAs($user($booking))->post(route('bookings.return', $booking))->assertForbidden();

    expect($booking->refresh()->released_at)->toBeNull();
})->with([
    'host' => [fn (Booking $booking) => $booking->host],
    'stranger' => [fn () => User::factory()->create()],
]);

it('tells each party what is pending on the booking page', function () {
    $booking = endedBooking();

    $this->actingAs($booking->petOwner)->get(route('bookings.show', $booking))
        ->assertSee(__('bookings.release.button'))
        ->assertSee('16/12/2026 10:00');
    $this->actingAs($booking->host)->get(route('bookings.show', $booking))
        ->assertDontSee(__('bookings.release.button'))
        ->assertSee(__('bookings.release.waiting', ['date' => '16/12/2026 10:00']));
});
