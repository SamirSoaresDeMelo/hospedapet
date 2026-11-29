<?php

use App\Services\SettlementCalculator;
use App\Support\Shares;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(TestCase::class);

/*
 * ERS section 4.3: 72 hours, V = R$ 450,00 and P = R$ 472,50.
 */
function expectShares(Shares $shares, int $refund, int $payout, int $fee): void
{
    expect([$shares->refund, $shares->payout, $shares->fee])->toBe([$refund, $payout, $fee]);
}

beforeEach(function () {
    $this->calculator = new SettlementCalculator;
    $this->startsAt = CarbonImmutable::parse('2026-12-10 10:00');
    $this->endsAt = $this->startsAt->addHours(72);
});

it('refunds everything when the host cancels', function () {
    expectShares($this->calculator->cancellationByHost(47250), 47250, 0, 0);
});

it('refunds the pet owner according to the notice (RN-13)', function (int $minutesBefore, array $expected) {
    $now = $this->startsAt->subMinutes($minutesBefore);

    expectShares($this->calculator->cancellationByPetOwner(45000, 47250, $this->startsAt, $now), ...$expected);
})->with([
    'two days before' => [2880, [47250, 0, 0]],
    'exactly 12 hours before' => [720, [47250, 0, 0]],
    'one minute less than 12 hours' => [719, [23625, 22500, 1125]],
    'one minute before' => [1, [23625, 22500, 1125]],
]);

it('keeps everything with the host when the pet owner interrupts (RN-14)', function () {
    expectShares($this->calculator->interruptionByPetOwner(45000, 47250), 0, 45000, 2250);
});

it('splits an interruption by the host in minutes, with the penalty (RN-15, RN-16)', function (int $hoursUsed, array $expected) {
    $now = $this->startsAt->addHours($hoursUsed);

    expectShares($this->calculator->interruptionByHost(45000, 47250, $this->startsAt, $this->endsAt, $now), ...$expected);
})->with([
    'ERS example, after 24 hours' => [24, [33863, 12750, 637]],
    'at the check in' => [0, [47250, 0, 0]],
    'at the end' => [72, [7088, 38250, 1912]],
]);

it('always adds up to the price, whatever the amounts and the moment (RN-20)', function () {
    mt_srand(20261127);

    foreach (range(1, 2000) as $attempt) {
        $base = mt_rand(1, 5_000_000);
        $price = intdiv($base * 105 + 50, 100);
        $now = $this->startsAt->addMinutes(mt_rand(-3000, 5000));

        foreach ([
            $this->calculator->cancellationByHost($price),
            $this->calculator->cancellationByPetOwner($base, $price, $this->startsAt, $now),
            $this->calculator->interruptionByPetOwner($base, $price),
            $this->calculator->interruptionByHost($base, $price, $this->startsAt, $this->endsAt, $now),
        ] as $shares) {
            expect($shares->refund + $shares->payout + $shares->fee)->toBe($price)
                ->and(min($shares->refund, $shares->payout, $shares->fee))->toBeGreaterThanOrEqual(0);
        }
    }
});

/*
 * ERS section 4.3, "stay completed": the same row of the matrix as an interruption by the pet owner.
 */
it('gives the platform exactly what is left of the price (RN-19)', function () {
    expectShares($this->calculator->interruptionByPetOwner(45000, 47250), 0, 45000, 2250);
});

it('counts the used part in whole minutes (RN-16)', function (string $moment, array $expected) {
    $now = CarbonImmutable::parse($moment);

    expectShares($this->calculator->interruptionByHost(45000, 47250, $this->startsAt, $this->endsAt, $now), ...$expected);
})->with([
    'before the check in' => ['2026-12-09 10:00:00', [47250, 0, 0]],
    'seconds do not complete a minute' => ['2026-12-10 10:00:59', [47250, 0, 0]],
    'after one minute' => ['2026-12-10 10:01:00', [47241, 9, 0]],
    'after half of the stay' => ['2026-12-11 22:00:00', [27169, 19125, 956]],
    'after the end' => ['2026-12-20 10:00:00', [7088, 38250, 1912]],
]);

it('rounds half a cent up for the pet owner and the host, not for the platform (RN-20)', function () {
    // 50% of 101 cents is 50,5 and 50% of 97 cents is 48,5.
    $late = $this->calculator->cancellationByPetOwner(97, 101, $this->startsAt, $this->startsAt->subMinute());

    expectShares($late, 51, 49, 1);
});

it('leaves the platform 5% of what the host receives, and nothing on a full refund (RN-19)', function () {
    mt_srand(20261115);

    foreach (range(1, 500) as $attempt) {
        $base = mt_rand(100, 5_000_000);
        $price = intdiv($base * 105 + 50, 100);
        $now = $this->startsAt->addMinutes(mt_rand(-3000, 4320));

        foreach ([
            $this->calculator->cancellationByPetOwner($base, $price, $this->startsAt, $now),
            $this->calculator->interruptionByPetOwner($base, $price),
            $this->calculator->interruptionByHost($base, $price, $this->startsAt, $this->endsAt, $now),
        ] as $shares) {
            // Up to two cents apart, because each value is rounded to a whole cent.
            expect(abs($shares->fee * 20 - $shares->payout))->toBeLessThanOrEqual(40);

            if ($shares->refund === $price) {
                expect($shares->payout)->toBe(0)->and($shares->fee)->toBe(0);
            }
        }
    }
});
