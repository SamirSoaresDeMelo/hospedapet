<?php

use App\Enums\BookingStatus;
use App\Enums\WalletEntryType;
use App\Models\Booking;
use App\Models\User;

function settledBooking(User $petOwner, User $host, int $refund, int $payout): Booking
{
    $booking = Booking::factory()->status(BookingStatus::Cancelled)->create([
        'pet_owner_id' => $petOwner->id,
        'base_amount_cents' => 45000,
        'price_cents' => 47250,
    ]);
    $booking->listing->forceFill(['user_id' => $host->id])->save();
    $booking->forceFill(['host_id' => $host->id])->save();

    foreach ([[$petOwner->id, WalletEntryType::Refund, $refund], [$host->id, WalletEntryType::Payout, $payout]] as [$userId, $type, $amount]) {
        $booking->walletEntries()->create(['user_id' => $userId, 'type' => $type, 'amount_cents' => $amount]);
    }
    $booking->walletEntries()->create(['user_id' => null, 'type' => WalletEntryType::Fee, 'amount_cents' => 47250 - $refund - $payout]);

    return $booking;
}

it('asks visitors to log in', function () {
    $this->get(route('wallet'))->assertRedirect(route('login'));
});

it('shows the balance as the sum of the user entries, with their origin (RF-24)', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    // RN-13: tutor cancelling late gets R$ 236,25; the host gets R$ 225,00.
    $asPetOwner = settledBooking($user, $other, 23625, 22500);
    $asHost = settledBooking($other, $user, 0, 45000);

    $this->actingAs($user)->get(route('wallet'))
        ->assertOk()
        ->assertSeeInOrder([__('wallet.balance'), 'R$&nbsp;686,25'], escape: false)
        ->assertSee(route('bookings.show', $asPetOwner))
        ->assertSee(route('bookings.show', $asHost))
        ->assertSeeInOrder(['Reembolso', '236,25'])
        ->assertSeeInOrder(['Repasse', '450,00'])
        // The other party's shares and the platform fee are not in this wallet.
        ->assertDontSee('225,00')
        ->assertDontSee('Taxa');
});

it('lists the payments still held apart from the balance (RN-18)', function () {
    $booking = Booking::factory()->status(BookingStatus::Confirmed)->create(['base_amount_cents' => 45000, 'price_cents' => 47250]);
    $booking->walletEntries()->create(['user_id' => null, 'type' => WalletEntryType::Hold, 'amount_cents' => 47250]);

    $this->actingAs($booking->petOwner)->get(route('wallet'))
        ->assertSeeInOrder([__('wallet.balance'), 'R$&nbsp;0,00', __('wallet.held_title'), __('wallet.you_paid'), 'R$&nbsp;472,50'], escape: false);

    $this->actingAs($booking->host)->get(route('wallet'))
        ->assertSeeInOrder([__('wallet.held_title'), __('wallet.you_receive'), 'R$&nbsp;450,00'], escape: false);
});

it('explains an empty wallet', function () {
    $this->actingAs(User::factory()->create())->get(route('wallet'))
        ->assertOk()
        ->assertSee(__('wallet.no_entries'))
        ->assertDontSee(__('wallet.held_title'));
});
