<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Activation Link Lifetime
    |--------------------------------------------------------------------------
    |
    | The number of hours an account activation link remains valid after an
    | administrator generates it.
    |
    */

    'expires_in_hours' => (int) env('INVITATION_EXPIRES_HOURS', 24),

];
