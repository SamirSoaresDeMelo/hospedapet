<?php

use App\Enums\BookingStatus;
use App\Enums\WalletEntryType;
use App\Models\Booking;
use App\Models\User;
use App\Services\CapacityService;

/**
 * A booking with the amounts of the ERS example, 72 hours long, starting at the given offset.
 */
function priced(BookingStatus $status, int $startsInHours = 120): Booking
{
    $startsAt = now()->addHours($startsInHours);
    $booking = Booking::factory()->status($status)->withPets(2)->create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addHours(72),
        'base_amount_cents' => 45000,
        'price_cents' => 47250,
        'service_fee_percent' => 5,
    ]);

    if (in_array($status, BookingStatus::occupyingSlots(), true)) {
        $booking->walletEntries()->create(['user_id' => null, 'type' => WalletEntryType::Hold, 'amount_cents' => 47250]);
    }

    return $booking;
}

function shares(Booking $booking): array
{
    $booking->refresh();

    return [$booking->refund_cents, $booking->payout_cents, $booking->fee_cents];
}

beforeEach(function () {
    $this->travelTo('2026-12-01 09:00:00');
});

it('lets each party give up before payment, without money (RF-16)', function () {
    $requested = priced(BookingStatus::Requested);
    $accepted = priced(BookingStatus::Accepted);

    // Nothing was paid yet, so the page cannot say it was.
    $this->actingAs($requested->petOwner)->get(route('bookings.show', $requested))
        ->assertSee('Valor da reserva')->assertDontSee('Valor pago');

    $this->actingAs($requested->host)->post(route('bookings.withdraw', $requested))->assertSessionHasErrors('rule');
    $this->actingAs($requested->petOwner)->post(route('bookings.withdraw', $requested))->assertSessionHasNoErrors();
    $this->actingAs($accepted->host)->post(route('bookings.withdraw', $accepted), ['reason' => 'Viagem'])->assertSessionHasNoErrors();

    expect($requested->refresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($accepted->refresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($accepted->events()->sole()->reason)->toBe('Viagem')
        ->and($accepted->walletEntries()->count())->toBe(0);
});

it('does not withdraw a paid booking', function () {
    $booking = priced(BookingStatus::Confirmed);

    $this->actingAs($booking->petOwner)->post(route('bookings.withdraw', $booking))->assertSessionHasErrors('rule');

    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed);
});

it('shows the amounts before cancelling and settles the wallet (RF-18, RNF-02)', function (string $actor, int $startsIn, array $expected, string $refundText) {
    $booking = priced(BookingStatus::Confirmed, $startsIn);
    $user = $actor === 'host' ? $booking->host : $booking->petOwner;

    $this->actingAs($user)->get(route('bookings.cancel.confirm', $booking))
        ->assertOk()
        ->assertSee($refundText, escape: false);
    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed);

    $this->post(route('bookings.cancel', $booking))->assertSessionHasNoErrors();

    expect($booking->refresh()->status)->toBe(BookingStatus::Cancelled)
        ->and(shares($booking))->toBe($expected)
        // Nothing stays held and the shares add up to what was paid.
        ->and((int) $booking->walletEntries()->where('type', WalletEntryType::Hold)->sum('amount_cents'))->toBe(0)
        ->and((int) $booking->walletEntries()->sum('amount_cents'))->toBe(47250)
        ->and((int) $booking->walletEntries()->where('user_id', $booking->pet_owner_id)->sum('amount_cents'))->toBe($expected[0])
        ->and((int) $booking->walletEntries()->where('user_id', $booking->host_id)->sum('amount_cents'))->toBe($expected[1]);
})->with([
    'pet owner, five days before' => ['owner', 120, [47250, 0, 0], 'R$&nbsp;472,50'],
    'pet owner, six hours before' => ['owner', 6, [23625, 22500, 1125], 'R$&nbsp;236,25'],
    'host, six hours before' => ['host', 6, [47250, 0, 0], 'R$&nbsp;472,50'],
]);

it('does not cancel after the check in time, nor twice', function () {
    $started = priced(BookingStatus::Confirmed, -1);
    $booking = priced(BookingStatus::Confirmed);

    $this->actingAs($started->petOwner)->post(route('bookings.cancel', $started))->assertSessionHasErrors('rule');
    $this->actingAs($booking->petOwner)->post(route('bookings.cancel', $booking));
    $this->post(route('bookings.cancel', $booking))->assertSessionHasErrors('rule');

    expect($booking->walletEntries()->count())->toBe(3);
});

it('interrupts at once for the pet owner, without refund, keeping the price held (RF-19)', function () {
    $booking = priced(BookingStatus::InProgress, -24);

    $this->actingAs($booking->petOwner)->get(route('bookings.interrupt.confirm', $booking))
        ->assertOk()->assertSee('R$&nbsp;450,00', escape: false);
    $this->post(route('bookings.interrupt', $booking))->assertSessionHasNoErrors();

    expect($booking->refresh()->status)->toBe(BookingStatus::Interrupted)
        ->and($booking->interrupted_at)->not->toBeNull()
        ->and(shares($booking))->toBe([0, 45000, 2250])
        ->and((int) $booking->walletEntries()->sum('amount_cents'))->toBe(47250);
});

it('interrupts for the host only when the pet owner accepts (RF-20)', function () {
    $booking = priced(BookingStatus::InProgress, -24);

    $this->actingAs($booking->host)
        ->post(route('bookings.interruption.request', $booking), ['reason' => 'Problema na casa'])
        ->assertSessionHasNoErrors();
    expect($booking->refresh()->status)->toBe(BookingStatus::InProgress)
        ->and($booking->hasPendingInterruption())->toBeTrue();

    $this->actingAs($booking->petOwner)->get(route('bookings.show', $booking))->assertSee('Problema na casa');
    $this->get(route('bookings.interruption.confirm', $booking))->assertOk()->assertSee('R$&nbsp;338,63', escape: false);
    $this->post(route('bookings.interruption.accept', $booking))->assertSessionHasNoErrors();

    expect($booking->refresh()->status)->toBe(BookingStatus::Interrupted)
        ->and(shares($booking))->toBe([33863, 12750, 637])
        ->and($booking->events()->count())->toBe(2);
});

it('keeps the stay when the pet owner refuses', function () {
    $booking = priced(BookingStatus::InProgress, -24);
    $this->actingAs($booking->host)->post(route('bookings.interruption.request', $booking), ['reason' => 'Motivo']);

    $this->actingAs($booking->petOwner)->post(route('bookings.interruption.refuse', $booking))->assertSessionHasNoErrors();

    expect($booking->refresh()->status)->toBe(BookingStatus::InProgress)
        ->and($booking->hasPendingInterruption())->toBeFalse()
        ->and($booking->refund_cents)->toBeNull();
    $this->post(route('bookings.interruption.accept', $booking))->assertSessionHasErrors('rule');
});

it('requires a reason and refuses requests outside the stay', function () {
    $running = priced(BookingStatus::InProgress, -24);
    $finished = priced(BookingStatus::InProgress, -80);
    $confirmed = priced(BookingStatus::Confirmed);

    $this->actingAs($running->host)->post(route('bookings.interruption.request', $running), ['reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($finished->host)->post(route('bookings.interruption.request', $finished), ['reason' => 'x'])->assertSessionHasErrors('rule');
    $this->actingAs($confirmed->petOwner)->post(route('bookings.interrupt', $confirmed))->assertSessionHasErrors('rule');
});

it('lets the request lapse at the end of the stay (RN-15)', function () {
    $booking = priced(BookingStatus::InProgress, -24);
    $this->actingAs($booking->host)->post(route('bookings.interruption.request', $booking), ['reason' => 'Motivo']);

    $this->travel(49)->hours();

    $this->actingAs($booking->petOwner)->post(route('bookings.interruption.accept', $booking))->assertSessionHasErrors('rule');
    expect($booking->refresh()->status)->toBe(BookingStatus::InProgress);
});

it('keeps third parties away and separates the roles (RNF-04)', function () {
    $booking = priced(BookingStatus::InProgress, -24);

    $this->actingAs(User::factory()->create());
    $this->get(route('bookings.show', $booking))->assertForbidden();
    $this->post(route('bookings.withdraw', $booking))->assertForbidden();
    $this->post(route('bookings.cancel', $booking))->assertForbidden();
    $this->post(route('bookings.interrupt', $booking))->assertForbidden();
    $this->get(route('bookings.index'))->assertOk()->assertDontSee(route('bookings.show', $booking));

    $this->actingAs($booking->host)->post(route('bookings.interrupt', $booking))->assertForbidden();
    $this->post(route('bookings.interruption.accept', $booking))->assertForbidden();
    $this->actingAs($booking->petOwner)->post(route('bookings.interruption.request', $booking), ['reason' => 'x'])->assertForbidden();
});

it('frees the slots of a cancelled stay (RN-03)', function () {
    $booking = priced(BookingStatus::Confirmed);
    $capacity = app(CapacityService::class);

    expect($capacity->peakOccupancy($booking->listing, $booking->starts_at, $booking->ends_at))->toBe(2);

    $this->actingAs($booking->petOwner)->post(route('bookings.cancel', $booking));

    expect($capacity->peakOccupancy($booking->listing, $booking->starts_at, $booking->ends_at))->toBe(0);
});
