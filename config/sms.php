<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SMS Provider
    |--------------------------------------------------------------------------
    |
    | The active delivery provider. `log` (the default) records every message
    | in the application log and the sms_deliveries table without touching
    | the network — the safe setting for development and tests. Switch to
    | `unifonic` or `taqnyat` and fill in the matching credentials below to
    | send real Saudi SMS (Unifonic / Taqnyat per the system design).
    |
    */

    'provider' => env('SMS_PROVIDER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Sender Name
    |--------------------------------------------------------------------------
    |
    | The alphanumeric sender ID shown on the parent's phone. Must be
    | registered with the provider (12 characters or fewer, Latin or
    | Arabic approved by the CMC).
    |
    */

    'from' => env('SMS_FROM', 'AlNoorSchool'),

    /*
    |--------------------------------------------------------------------------
    | Unifonic
    |--------------------------------------------------------------------------
    */

    'unifonic' => [
        'app_sid' => env('SMS_UNIFONIC_APP_SID', ''),
        'sender' => env('SMS_UNIFONIC_SENDER', ''),
        'endpoint' => env('SMS_UNIFONIC_ENDPOINT', 'https://el.cloud.unifonic.com/rest/SMS/Messages'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Taqnyat
    |--------------------------------------------------------------------------
    */

    'taqnyat' => [
        'token' => env('SMS_TAQNYAT_TOKEN', ''),
        'sender' => env('SMS_TAQNYAT_SENDER', ''),
        'endpoint' => env('SMS_TAQNYAT_ENDPOINT', 'https://api.taqnyat.sa/v1/messages'),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP timeout (seconds)
    |--------------------------------------------------------------------------
    */

    'timeout' => 15,
];
