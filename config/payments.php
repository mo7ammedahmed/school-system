<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Manual Self-Service Payments
    |--------------------------------------------------------------------------
    |
    | This developer/demo convenience lets a student or parent settle an owned
    | invoice without a payment gateway. The controller also requires a local
    | or testing environment, so this path can never be enabled in production.
    |
    */
    'allow_manual_self_service' => env('PAYMENTS_ALLOW_MANUAL_SELF_SERVICE', false),
];
