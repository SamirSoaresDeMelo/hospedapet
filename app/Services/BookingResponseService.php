<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingAccepted;
use App\Notifications\BookingDeclined;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * RF-15: the host answers a request. Accepting holds no slot: they are only guaranteed when the
 * pet owner pays (RN-12).
 */
class BookingResponseService
{
    public function __construct(
        private readonly BookingLifecycleService $lifecycle,
        private readonly BookingNotifier $notifier,
    ) {}

    /**
     * Starts the payment deadline: 24 hours, or the check in if it comes first (RN-12).
     *
     * @throws BusinessRuleException when the request can no longer be answered
     */
    public function accept(Booking $booking, User $host): void
    {
        $this->answer($booking, $host, function (Booking $locked) use ($host): void {
            $locked->payment_due_at = now()->toImmutable()->addHours(config('hospedapet.payment_hours'))->min($locked->starts_at);

            $this->lifecycle->transition($locked, BookingStatus::Accepted, $host);
            $this->notifier->notify($locked, new BookingAccepted($locked), 'pet_owner');
        });
    }

    /**
     * @throws BusinessRuleException when the request can no longer be answered
     */
    public function decline(Booking $booking, User $host, ?string $reason = null): void
    {
        $this->answer($booking, $host, function (Booking $locked) use ($host, $reason): void {
            $this->lifecycle->transition($locked, BookingStatus::Declined, $host, $reason);
            $this->notifier->notify($locked, new BookingDeclined($locked), 'pet_owner');
        });
    }

    /**
     * @param  Closure(Booking): void  $action
     */
    private function answer(Booking $booking, User $host, Closure $action): void
    {
        DB::transaction(function () use ($booking, $host, $action): void {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canBeAnsweredBy($host)) {
                throw new BusinessRuleException('bookings.invalid_action');
            }

            $action($locked);
        });

        $booking->refresh();
    }
}
