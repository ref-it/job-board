<?php

// ALTCHA: the browser proves some work before a form is sent, see App\Support\Captcha.
// Browsers only do so with HTTPS, or on localhost.
return [
    'disable' => env('CAPTCHA_DISABLE', false),

    // seconds until a challenge, solved or not, is no longer accepted
    'expires' => 1200,

    // The work: up to max_counter keys are derived, each with cost iterations
    // of PBKDF2. Between half of max_counter and all of it is needed.
    'cost' => 5000,
    'max_counter' => 750,
];
