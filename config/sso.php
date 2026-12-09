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
        'ticketing' => [
            'url' => env('SSO_TICKETING_URL', 'http://localhost:3000'),
            'secret' => env('SSO_SHARED_SECRET', ''),
        ],
    ],

    // Secret protecting the internal credential-check API (services call it
    // with an X-SSO-Secret header). Same value as the launch secrets.
    'shared_secret' => env('SSO_SHARED_SECRET', ''),

    // Lifetime of a minted launch token, in seconds. Keep short.
    'token_ttl' => 30,

];
