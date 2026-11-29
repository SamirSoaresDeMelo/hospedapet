<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingCancelled;
use App\Notifications\BookingInterrupted;
use App\Notifications\InterruptionRequested;
use App\Support\Shares;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Withdrawals, cancellations and interruptions (RF-16, RF-18 to RF-20).
 *
 * A cancellation is settled at once. An interrupted stay keeps the price held with its shares
 * recorded, until the payment is released after the pet is returned (RN-18).
 */
class BookingCancellationService
{
    public function __construct(
        private readonly SettlementCalculator $calculator,
        private readonly BookingLifecycleService $lifecycle,
        private readonly WalletService $wallet,
        private readonly BookingNotifier $notifier,
    ) {}

    /**
     * RF-16: giving up before payment has no financial effect.
     */
    public function withdraw(Booking $booking, User $actor, ?string $reason = null): void
    {
        $this->withLocked($booking, function (Booking $locked) use ($actor, $reason): void {
            $this->ensure($locked->canBeWithdrawnBy($actor));

            $this->lifecycle->transition($locked, BookingStatus::Cancelled, $actor, $reason);
            $this->notifier->notify($locked, new BookingCancelled($locked), $locked->isHost($actor) ? 'pet_owner' : 'host');
        });
    }

    /**
     * Amounts shown before confirming a cancellation (RNF-02).
     */
    public function previewCancellation(Booking $booking, User $actor): Shares
    {
        $this->ensure($booking->canBeCancelled());
        $this->ensurePriced($booking);

        return $booking->isHost($actor)
            ? $this->calculator->cancellationByHost($booking->price_cents)
            : $this->calculator->cancellationByPetOwner($booking->base_amount_cents, $booking->price_cents, $booking->starts_at, now());
    }

    /**
     * RF-18 and RN-13.
     */
    public function cancel(Booking $booking, User $actor, ?string $reason = null): void
    {
        $this->withLocked($booking, function (Booking $locked) use ($actor, $reason): void {
            $shares = $this->previewCancellation($locked, $actor);

            $this->recordShares($locked, $shares);
            $this->lifecycle->transition($locked, BookingStatus::Cancelled, $actor, $reason);
            $this->wallet->settle($locked, $shares);
            $this->notifier->notify($locked, new BookingCancelled($locked), 'both');
        });
    }

    public function previewInterruptionByPetOwner(Booking $booking): Shares
    {
        $this->ensure($booking->canBeInterrupted());
        $this->ensurePriced($booking);

        return $this->calculator->interruptionByPetOwner($booking->base_amount_cents, $booking->price_cents);
    }

    /**
     * RF-19 and RN-14: immediate, without the host's acceptance.
     */
    public function interruptByPetOwner(Booking $booking, User $petOwner): void
    {
        $this->withLocked($booking, function (Booking $locked) use ($petOwner): void {
            $this->interrupt($locked, $petOwner, $this->previewInterruptionByPetOwner($locked), __('bookings.history_notes.by_pet_owner'));
        });
    }

    /**
     * RF-20: the host asks, with a reason. Nothing changes until the pet owner accepts.
     */
    public function requestInterruption(Booking $booking, User $host, string $reason): void
    {
        $this->withLocked($booking, function (Booking $locked) use ($host, $reason): void {
            $this->ensure($locked->canBeInterrupted() && ! $locked->hasPendingInterruption());

            $locked->interruption_requested_at = now();
            $locked->interruption_reason = $reason;
            $locked->save();

            $this->lifecycle->note($locked, $host, __('bookings.history_notes.requested', ['reason' => $reason]));
            $this->notifier->notify($locked, new InterruptionRequested($locked), 'pet_owner');
        });
    }

    public function previewInterruptionByHost(Booking $booking): Shares
    {
        $this->ensure($booking->hasPendingInterruption());
        $this->ensurePriced($booking);

        return $this->calculator->interruptionByHost(
            $booking->base_amount_cents,
            $booking->price_cents,
            $booking->starts_at,
            $booking->ends_at,
            now(),
        );
    }

    /**
     * RN-15: the amounts are those of the moment of the acceptance.
     */
    public function acceptInterruption(Booking $booking, User $petOwner): void
    {
        $this->withLocked($booking, function (Booking $locked) use ($petOwner): void {
            $this->interrupt($locked, $petOwner, $this->previewInterruptionByHost($locked), __('bookings.history_notes.accepted'));
        });
    }

    /**
     * RN-15: a refusal keeps the stay as it was.
     */
    public function refuseInterruption(Booking $booking, User $petOwner): void
    {
        $this->withLocked($booking, function (Booking $locked) use ($petOwner): void {
            $this->ensure($locked->hasPendingInterruption());

            $locked->interruption_requested_at = null;
            $locked->interruption_reason = null;
            $locked->save();

            $this->lifecycle->note($locked, $petOwner, __('bookings.history_notes.refused'));
        });
    }

    private function interrupt(Booking $booking, User $actor, Shares $shares, string $note): void
    {
        $this->recordShares($booking, $shares);
        $booking->interrupted_at = now();

        $this->lifecycle->transition($booking, BookingStatus::Interrupted, $actor, $note);
        $this->notifier->notify($booking, new BookingInterrupted($booking), 'both');
    }

    private function recordShares(Booking $booking, Shares $shares): void
    {
        $booking->refund_cents = $shares->refund;
        $booking->payout_cents = $shares->payout;
        $booking->fee_cents = $shares->fee;
    }

    /**
     * Two actions on the same booking are serialized and each one sees the other's result.
     *
     * @param  Closure(Booking): void  $action
     */
    private function withLocked(Booking $booking, Closure $action): void
    {
        DB::transaction(function () use ($booking, $action): void {
            $action(Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail());
        }, 3);

        $booking->refresh();
    }

    private function ensure(bool $allowed): void
    {
        if (! $allowed) {
            throw new BusinessRuleException('bookings.invalid_action');
        }
    }

    private function ensurePriced(Booking $booking): void
    {
        if ($booking->price_cents === null) {
            throw new BusinessRuleException('bookings.without_amounts');
        }
    }
}
