<?php

/*
 * Business parameters fixed by the ERS. Read them with config('hospedapet.…').
 */
return [
    'consent_versions' => [
        'terms' => '1.0',
        'privacy' => '1.0',
    ],

    // RN-07: added to every price shown to a pet owner.
    'service_fee_percent' => 5,

    // RN-11 and RN-12: deadlines of the host to answer and of the pet owner to pay, in hours.
    'response_hours' => 48,
    'payment_hours' => 24,

    // RN-18: automatic release of the payment after the end or the interruption, in hours.
    'release_hours' => 72,

    // RF-27: a review can be changed for this many hours.
    'review_edit_hours' => 24,

    // RN-21: longest review comment.
    'review_comment_max' => 500,

    // RN-05: longest booking, in nights of up to 24 hours.
    'max_nights' => 30,

    // RN-13: notice for a full refund and what the pet owner gets with less than that.
    'full_refund_hours' => 12,
    'late_refund_percent' => 50,

    // RN-15: penalty over the part of the stay already used when the host interrupts it.
    'interruption_penalty_percent' => 15,

    'max_capacity' => 50,

    // RF-08: upper bound of a daily rate typed by the host (R$ 10.000,00).
    'max_daily_rate_cents' => 1_000_000,

    'search_page_size' => 12,

    // RNF-04: uploads are images of up to 5 MB.
    'photo_max_kilobytes' => 5120,

    // RF-07: a listing has 1 to 10 photos; the minimum is checked when it is published.
    'listing_photos_max' => 10,
];
