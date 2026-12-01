<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Self-Service Account Deletion
    |--------------------------------------------------------------------------
    |
    | Whether users may delete their own account from the profile settings.
    | Accounts are managed by administrators, so this is off by default. The
    | last active administrator cannot be deleted either way.
    |
    */

    'self_deletion' => (bool) env('ACCOUNT_SELF_DELETION', false),

];
