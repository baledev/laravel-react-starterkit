<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | How many days records are kept before the daily "model:prune" command
    | deletes them. Zero, or an empty value, keeps them forever. Sign-ins hold
    | IP addresses and grow faster, so they are kept for a shorter time.
    |
    */

    'retention_days' => [
        'changes' => (int) env('AUDIT_LOG_RETENTION_DAYS', 365),
        'sign_ins' => (int) env('SIGN_IN_RETENTION_DAYS', 90),
    ],

];
