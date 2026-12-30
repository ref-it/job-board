<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Inactive accounts of organisations
    |--------------------------------------------------------------------------
    |
    | After this many days without a login (or since the account was created)
    | an organisation is asked by email whether it still needs its account.
    | Without a login within the grace days after that email, the account is
    | deleted along with its job offers. Empty turns the check off. See the
    | daily command accounts:prune-inactive, like in StuMV.
    |
    */

    'inactive_after_days' => filled(env('ACCOUNT_INACTIVE_AFTER_DAYS')) ? (int) env('ACCOUNT_INACTIVE_AFTER_DAYS') : null,

    'deletion_grace_days' => (int) env('ACCOUNT_DELETION_GRACE_DAYS', 30),

];
