<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\PaymentReleased;
use App\Support\Shares;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * RF-21 and RN-18: after a stay ends or is interrupted, the pet owner confirms the pet came back
 * safely and the held payment is released. Without the confirmation, the system releases it
 * after 72 hours and records that the return was presumed.
 */
class BookingReleaseService
{
    public function __construct(
        private readonly BookingLifecycleService $lifecycle,
        private readonly SettlementCalculator $calculator,
        private readonly WalletService $wallet,
        private readonly BookingNotifier $notifier,
    ) {}

    /**
     * @throws BusinessRuleException when there is nothing to release
     */
    public function confirmReturn(Booking $booking, User $petOwner): void
    {
        $released = $this->release($booking->id, function (Booking $locked) use ($petOwner): bool {
            return $locked->canConfirmReturn($petOwner);
        }, $petOwner, false);

        if (! $released) {
            throw new BusinessRuleException('bookings.invalid_action');
        }

        $booking->refresh();
    }

    /**
     * The scheduled routine (RF-29). Idempotent: a released booking is never released again.
     *
     * @return int how many payments were released
     */
    public function releaseOverdue(): int
    {
        $limit = now()->subHours(config('hospedapet.release_hours'));

        $due = Booking::query()
            ->whereNull('released_at')
            ->whereNotNull('price_cents')
            ->where(fn ($query) => $query
                ->where(fn ($completed) => $completed->where('status', BookingStatus::Completed)->where('ends_at', '<=', $limit))
                ->orWhere(fn ($interrupted) => $interrupted->where('status', BookingStatus::Interrupted)->where('interrupted_at', '<=', $limit)))
            ->pluck('id');

        return $due->filter(fn (int $id): bool => $this->release($id, fn (Booking $locked): bool => $locked->isReleaseOverdue(), null, true))->count();
    }

    /**
     * @param  Closure(Booking): bool  $isAllowed  checked with the booking locked
     */
    private function release(int $bookingId, Closure $isAllowed, ?User $actor, bool $presumed): bool
    {
        return DB::transaction(function () use ($bookingId, $isAllowed, $actor, $presumed): bool {
            $booking = Booking::query()->whereKey($bookingId)->lockForUpdate()->first();

            if ($booking === null || ! $isAllowed($booking)) {
                return false;
            }

            $this->wallet->settle($booking, $this->shares($booking));

            $booking->released_at = now();
            $booking->return_presumed = $presumed;
            $booking->save();

            $this->lifecycle->note($booking, $actor, __($presumed ? 'bookings.history_notes.released_presumed' : 'bookings.history_notes.released'));
            $this->notifier->notify($booking, new PaymentReleased($booking), 'both');

            return true;
        });
    }

    /**
     * Interruptions and completed stays record their shares when they happen; a stay completed
     * before that was recorded gets the shares of a full stay (RN-19).
     */
    private function shares(Booking $booking): Shares
    {
        if ($booking->refund_cents === null) {
            $shares = $this->calculator->completion($booking->base_amount_cents, $booking->price_cents);
            $booking->refund_cents = $shares->refund;
            $booking->payout_cents = $shares->payout;
            $booking->fee_cents = $shares->fee;

            return $shares;
        }

        return new Shares($booking->refund_cents, $booking->payout_cents, $booking->fee_cents);
    }
}
