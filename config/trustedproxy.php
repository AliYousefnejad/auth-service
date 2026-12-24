<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated IP addresses or ranges of your load balancers. Laravel
    | reads the visitor's real IP address from their headers. Leave this
    | empty without a proxy, or visitors could fake their IP address.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
