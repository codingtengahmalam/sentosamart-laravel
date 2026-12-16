<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Simulated Store System
    |--------------------------------------------------------------------------
    |
    | The simulator serves the Store System contract from this same app. The
    | seeded Stores point at it through the app's internal address, which
    | defaults to APP_URL, and authenticate with the simulator's access token.
    |
    */

    'simulator' => [
        'base_url' => env('INTERNAL_BASE_URL') ?: env('APP_URL', 'http://localhost'),
        'access_token' => env('SIMULATOR_ACCESS_TOKEN') ?: 'simulator-demo-token',
    ],

];
