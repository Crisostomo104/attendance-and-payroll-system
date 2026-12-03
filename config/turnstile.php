<?php

return [
    'enabled' => filter_var(env('TURNSTILE_ENABLED', true), FILTER_VALIDATE_BOOL),
    'site_key' => env('TURNSTILE_SITE_KEY'),
    'secret_key' => env('TURNSTILE_SECRET_KEY'),
    'ca_bundle' => env('TURNSTILE_CA_BUNDLE'),
    'hostname' => env('TURNSTILE_HOSTNAME'),
    'action' => 'login',
    'enforce_context' => filter_var(
        env('TURNSTILE_ENFORCE_CONTEXT', env('APP_ENV') === 'production'),
        FILTER_VALIDATE_BOOL
    ),
];
