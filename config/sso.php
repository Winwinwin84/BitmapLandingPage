<?php

/*
|--------------------------------------------------------------------------
| Launch SSO
|--------------------------------------------------------------------------
|
| Services that accept a signed launch token minted by Staff Hub.
| Each service verifies the token with the same shared secret, opens its
| own local session, and never stores the token.
|
*/

return [

    'services' => [
        'tracker' => [
            'url' => env('SSO_TRACKER_URL', 'http://localhost:8628'),
            'secret' => env('SSO_SHARED_SECRET', ''),
        ],
    ],

    // Lifetime of a minted launch token, in seconds. Keep short.
    'token_ttl' => 30,

];
