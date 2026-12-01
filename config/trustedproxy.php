<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Set this when the application runs behind a reverse proxy, so generated
    | URLs (such as activation links) use the public host and protocol. It
    | accepts a comma separated list of IP addresses, or "*". Leave it
    | empty when clients connect to the application server directly.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
