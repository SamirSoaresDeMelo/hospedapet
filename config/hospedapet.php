<?php

/*
 * Business parameters fixed by the ERS. Read them with config('hospedapet.…').
 */
return [
    'consent_versions' => [
        'terms' => '1.0',
        'privacy' => '1.0',
    ],

    // RNF-04: uploads are images of up to 5 MB.
    'photo_max_kilobytes' => 5120,
];
