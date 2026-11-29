<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Notifications\BookingExpired;
use App\Notifications\StayCompleted;
use App\Notifications\StayStarted;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * RF-29: the changes that happen by time, made by the system (no actor). Each one locks the
 * booking and checks it again, so running a routine twice changes nothing more (RNF-07).
 */
class BookingScheduleService
{
    public function __construct(
        private readonly BookingLifecycleService $lifecycle,
        private readonly SettlementCalculator $calculator,
        private readonly BookingNotifier $notifier,
    ) {}

    /**
     * RN-11: 48 hours without an answer, or the check in reached.
     */
    public function expireRequests(): int
    {
        return $this->apply(
            fn (Builder $query) => $query->where('status', BookingStatus::Requested)->where(fn (Builder $due) => $due
                ->where('response_due_at', '<=', now())
                ->orWhere('starts_at', '<=', now())),
            fn (Booking $booking): bool => $booking->status === BookingStatus::Requested
                && ($booking->response_due_at?->lte(now()) || $booking->starts_at->lte(now())),
            fn (Booking $booking) => $this->expire($booking, __('bookings.history_notes.response_expired')),
        );
    }

    /**
     * RN-12: 24 hours without the payment, or the check in reached.
     */
    public function expireAcceptances(): int
    {
        return $this->apply(
            fn (Builder $query) => $query->where('status', BookingStatus::Accepted)->where(fn (Builder $due) => $due
                ->where('payment_due_at', '<=', now())
                ->orWhere('starts_at', '<=', now())),
            fn (Booking $booking): bool => $booking->status === BookingStatus::Accepted
                && ($booking->payment_due_at?->lte(now()) || $booking->starts_at->lte(now())),
            fn (Booking $booking) => $this->expire($booking, __('bookings.history_notes.payment_expired')),
        );
    }

    /**
     * RN-17: a confirmed stay begins at its check in.
     */
    public function startStays(): int
    {
        return $this->apply(
            fn (Builder $query) => $query->where('status', BookingStatus::Confirmed)->where('starts_at', '<=', now()),
            fn (Booking $booking): bool => $booking->status === BookingStatus::Confirmed && $booking->starts_at->lte(now()),
            function (Booking $booking): void {
                $this->lifecycle->transition($booking, BookingStatus::InProgress, null);
                $this->notifier->notify($booking, new StayStarted($booking), 'both');
            },
        );
    }

    /**
     * RN-17: a stay under way ends at its check out. The shares of a full stay are recorded now
     * (RN-19) and settled when the payment is released (RN-18). A pending interruption request
     * lapses (RN-15).
     */
    public function completeStays(): int
    {
        return $this->apply(
            fn (Builder $query) => $query->where('status', BookingStatus::InProgress)->where('ends_at', '<=', now()),
            fn (Booking $booking): bool => $booking->status === BookingStatus::InProgress && $booking->ends_at->lte(now()),
            function (Booking $booking): void {
                if ($booking->price_cents !== null) {
                    $shares = $this->calculator->completion($booking->base_amount_cents, $booking->price_cents);
                    $booking->refund_cents = $shares->refund;
                    $booking->payout_cents = $shares->payout;
                    $booking->fee_cents = $shares->fee;
                }

                $booking->interruption_requested_at = null;
                $booking->interruption_reason = null;

                $this->lifecycle->transition($booking, BookingStatus::Completed, null);
                $this->notifier->notify($booking, new StayCompleted($booking), 'both');
            },
        );
    }

    private function expire(Booking $booking, string $reason): void
    {
        $this->lifecycle->transition($booking, BookingStatus::Expired, null, $reason);
        $this->notifier->notify($booking, new BookingExpired($booking), 'both');
    }

    /**
     * @param  Closure(Builder<Booking>): mixed  $select  the bookings due
     * @param  Closure(Booking): bool  $isStillDue  checked again with the row locked
     * @param  Closure(Booking): void  $change
     * @return int how many bookings changed
     */
    private function apply(Closure $select, Closure $isStillDue, Closure $change): int
    {
        $changed = 0;
        $query = Booking::query();
        $select($query);

        foreach ($query->pluck('id') as $id) {
            $changed += DB::transaction(function () use ($id, $isStillDue, $change): int {
                $booking = Booking::query()->whereKey($id)->lockForUpdate()->first();

                if ($booking === null || ! $isStillDue($booking)) {
                    return 0;
                }

                $change($booking);

                return 1;
            });
        }

        return $changed;
    }
}
