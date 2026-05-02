<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Online checkout session timeout (minutes)
    |--------------------------------------------------------------------------
    |
    | Draft checkout orders expire after this window. During the checkout session,
    | selected reserved seats are held server-side as `held_online` until expiration
    | or completion. Override with SEAT_ONLINE_HOLD_MINUTES in .env.
    |
    */
    'online_hold_minutes' => (int) env('SEAT_ONLINE_HOLD_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Offline (cash/check) seat hold (hours)
    |--------------------------------------------------------------------------
    |
    | Manual/offline orders can hold seats for this duration before they should
    | be released by a future expiration job. This is additive and does not
    | change existing checkout behavior.
    |
    */
    'offline_hold_hours' => (int) env('SEAT_OFFLINE_HOLD_HOURS', 48),

    /*
    |--------------------------------------------------------------------------
    | Public checkout offline payments
    |--------------------------------------------------------------------------
    |
    | When enabled, buyers can choose cash/check at checkout. Defaults to off
    | to avoid changing existing production behavior until explicitly enabled.
    |
    */
    'public_offline_payments_enabled' => (bool) env('PUBLIC_OFFLINE_PAYMENTS_ENABLED', false),

];
