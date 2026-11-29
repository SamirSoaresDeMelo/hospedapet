<?php

namespace App\Services;

use App\Enums\WalletEntryType;
use App\Models\Booking;
use App\Support\Shares;

/**
 * The simulated wallet ledger (RF-24). Entries are never changed (RNF-06) and those of a booking
 * always add up to zero once it is settled: the held price goes out and the shares come in.
 */
class WalletService
{
    /**
     * RF-17: the platform holds P until the release (RN-18).
     */
    public function hold(Booking $booking): void
    {
        $booking->walletEntries()->create(['user_id' => null, 'type' => WalletEntryType::Hold, 'amount_cents' => $booking->price_cents]);
    }

    /**
     * Takes the price out of the held amount and gives each party its share (RN-19).
     */
    public function settle(Booking $booking, Shares $shares): void
    {
        $entries = [
            [null, WalletEntryType::Hold, -$booking->price_cents],
            [$booking->pet_owner_id, WalletEntryType::Refund, $shares->refund],
            [$booking->host_id, WalletEntryType::Payout, $shares->payout],
            [null, WalletEntryType::Fee, $shares->fee],
        ];

        foreach ($entries as [$userId, $type, $amount]) {
            if ($amount !== 0) {
                $booking->walletEntries()->create(['user_id' => $userId, 'type' => $type, 'amount_cents' => $amount]);
            }
        }
    }
}
