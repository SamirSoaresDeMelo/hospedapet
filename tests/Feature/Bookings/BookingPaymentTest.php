<?php

use App\Enums\BookingStatus;
use App\Enums\WalletEntryType;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(9, 0));
});

function acceptedBooking(array $attributes = [], ?Listing $listing = null): Booking
{
    $factory = Booking::factory()->status(BookingStatus::Accepted)->withPets();

    return ($listing ? $factory->for($listing) : $factory)->create([
        'starts_at' => '2026-12-10 10:00',
        'ends_at' => '2026-12-13 10:00',
        'payment_due_at' => '2026-12-02 09:00',
        'base_amount_cents' => 45000,
        'price_cents' => 47250,
        'service_fee_percent' => 5,
        ...$attributes,
    ]);
}

it('shows the amounts before the payment (RNF-02)', function () {
    $booking = acceptedBooking();

    $this->actingAs($booking->petOwner)->get(route('bookings.pay.confirm', $booking))
        ->assertOk()
        ->assertSeeInOrder(['R$&nbsp;450,00', 'R$&nbsp;22,50', 'R$&nbsp;472,50'], escape: false)
        ->assertSee('Pague até 02/12/2026 09:00 para garantir as vagas.');
});

it('confirms the booking and holds the price (RF-17)', function () {
    $booking = acceptedBooking([], Listing::factory()->create(['street' => 'Rua das Acácias', 'street_number' => '448']));

    $this->actingAs($booking->petOwner)
        ->post(route('bookings.pay', $booking))
        ->assertRedirect(route('bookings.confirmed', $booking));

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->walletEntries->map->only(['user_id', 'type', 'amount_cents'])->all())
        ->toBe([['user_id' => null, 'type' => WalletEntryType::Hold, 'amount_cents' => 47250]])
        ->and($booking->events()->latest('id')->first()->to_status)->toBe(BookingStatus::Confirmed);

    // RN-22: the full address is released with the payment.
    $this->get(route('bookings.confirmed', $booking))
        ->assertOk()
        ->assertSee(__('bookings.confirmed.title'))
        ->assertSee('Rua das Acácias, 448')
        ->assertSee('R$&nbsp;472,50', escape: false);
});

it('refuses the payment when the last slot was taken, keeping the booking accepted (RN-12)', function () {
    $listing = Listing::factory()->create(['capacity' => 1]);
    acceptedBooking(['status' => BookingStatus::Confirmed], $listing);
    $booking = acceptedBooking([], $listing);

    $this->actingAs($booking->petOwner)
        ->post(route('bookings.pay', $booking))
        ->assertRedirect(route('bookings.show', $booking))
        ->assertSessionHasErrors(['rule' => __('bookings.payment.no_room')]);

    expect($booking->refresh()->status)->toBe(BookingStatus::Accepted)
        ->and($booking->walletEntries)->toBeEmpty();
});

it('refuses the payment after the deadline or the check in (RN-12)', function (string $now) {
    $booking = acceptedBooking(['starts_at' => '2026-12-02 06:00', 'ends_at' => '2026-12-03 06:00']);
    $this->travelTo($now);

    $this->actingAs($booking->petOwner)
        ->post(route('bookings.pay', $booking))
        ->assertSessionHasErrors(['rule' => __('bookings.invalid_action')]);

    expect($booking->refresh()->status)->toBe(BookingStatus::Accepted);
})->with([
    'check in reached before the deadline' => ['2026-12-02 06:00'],
    'deadline reached' => ['2026-12-02 09:00'],
]);

it('takes a single payment from repeated clicks', function () {
    $booking = acceptedBooking();
    $this->actingAs($booking->petOwner);

    $this->post(route('bookings.pay', $booking))->assertRedirect(route('bookings.confirmed', $booking));
    $this->post(route('bookings.pay', $booking))->assertSessionHasErrors(['rule' => __('bookings.invalid_action')]);

    expect($booking->walletEntries()->count())->toBe(1);
});

it('pays only accepted bookings', function (BookingStatus $status) {
    $booking = acceptedBooking(['status' => $status]);

    $this->actingAs($booking->petOwner)
        ->post(route('bookings.pay', $booking))
        ->assertSessionHasErrors('rule');

    expect($booking->refresh()->status)->toBe($status);
})->with([BookingStatus::Requested, BookingStatus::Cancelled, BookingStatus::Expired]);

it('lets only the pet owner pay', function (Closure $user) {
    $booking = acceptedBooking();

    $this->actingAs($user($booking))->post(route('bookings.pay', $booking))->assertForbidden();

    expect($booking->refresh()->status)->toBe(BookingStatus::Accepted);
})->with([
    'host' => [fn (Booking $booking) => $booking->host],
    'stranger' => [fn () => User::factory()->create()],
]);

it('offers the payment on the booking page while it is possible', function () {
    $booking = acceptedBooking();

    $this->actingAs($booking->petOwner)->get(route('bookings.show', $booking))->assertSee(route('bookings.pay.confirm', $booking));
    $this->actingAs($booking->host)->get(route('bookings.show', $booking))->assertDontSee(route('bookings.pay.confirm', $booking));
});
