<?php

use App\Enums\ListingStatus;

it('allows only the status changes of RF-11', function (ListingStatus $from, ListingStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with(function () {
    $allowed = [
        'draft->published',
        'published->paused',
        'published->archived',
        'paused->published',
        'paused->archived',
    ];

    foreach (ListingStatus::cases() as $from) {
        foreach (ListingStatus::cases() as $to) {
            $change = "{$from->value}->{$to->value}";

            yield $change => [$from, $to, in_array($change, $allowed, true)];
        }
    }
});
