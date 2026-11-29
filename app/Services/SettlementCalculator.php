<?php

namespace App\Services;

use App\Support\Shares;
use Carbon\CarbonInterface;

/**
 * ERS section 4.2, with integers only. The pet owner and host shares are rounded half up and the
 * platform keeps the difference, so the three always add up to the price (RN-20).
 *
 * V is the base amount and P the price paid, both in cents.
 */
class SettlementCalculator
{
    /**
     * RN-13: cancellation by the host before the check in.
     */
    public function cancellationByHost(int $price): Shares
    {
        return new Shares($price, 0, 0);
    }

    /**
     * RN-13: cancellation by the pet owner before the check in.
     */
    public function cancellationByPetOwner(int $base, int $price, CarbonInterface $startsAt, CarbonInterface $now): Shares
    {
        $limit = $startsAt->toImmutable()->subHours(config('hospedapet.full_refund_hours'));

        if ($now <= $limit) {
            return new Shares($price, 0, 0);
        }

        $percent = config('hospedapet.late_refund_percent');

        return $this->shares($price, $this->divide($price * $percent, 100), $this->divide($base * (100 - $percent), 100));
    }

    /**
     * RN-19: a stay that reached its end pays the whole base amount to the host.
     */
    public function completion(int $base, int $price): Shares
    {
        return $this->shares($price, 0, $base);
    }

    /**
     * RN-14: interruption by the pet owner has no refund.
     */
    public function interruptionByPetOwner(int $base, int $price): Shares
    {
        return $this->shares($price, 0, $base);
    }

    /**
     * RN-15 and RN-16: the pet owner gets back the remaining part plus the penalty over the part
     * already used; the host keeps the used part without the penalty. Fractions are in minutes.
     */
    public function interruptionByHost(int $base, int $price, CarbonInterface $startsAt, CarbonInterface $endsAt, CarbonInterface $now): Shares
    {
        $total = (int) $startsAt->diffInMinutes($endsAt);
        $used = min($total, max(0, (int) $startsAt->diffInMinutes($now)));
        $penalty = config('hospedapet.interruption_penalty_percent');

        return $this->shares(
            $price,
            $this->divide($price * (100 * ($total - $used) + $penalty * $used), 100 * $total),
            $this->divide($base * (100 - $penalty) * $used, 100 * $total),
        );
    }

    private function shares(int $price, int $refund, int $payout): Shares
    {
        return new Shares($refund, $payout, $price - $refund - $payout);
    }

    /**
     * Integer division rounded half up, for non negative values.
     */
    private function divide(int $numerator, int $denominator): int
    {
        return intdiv(2 * $numerator + $denominator, 2 * $denominator);
    }
}
