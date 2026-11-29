<?php

return [
    'keys' => [
        'ed25519-1' => [
            'private' => env('JWT_PRIVATE_KEY_PATH', storage_path('app/jwt/private.key')),
            'public' => env('JWT_PUBLIC_KEY_PATH', storage_path('app/jwt/public.key')),
        ],
    ],

    'active_kid' => env('JWT_KID', 'ed25519-1'),
    'ttl_minutes' => (int) env('JWT_TTL_MINUTES', env('ACCESS_TOKEN_EXPIRATION', 15)),
    'refresh_ttl_minutes' => (int) env('REFRESH_TOKEN_EXPIRATION', 43200),
    'issuer' => env('JWT_ISSUER', 'wassimo-identity'),
    'audience' => env('JWT_AUDIENCE', 'wassimo-gateway'),
    'algorithm' => 'EdDSA',
    'leeway_seconds' => (int) env('JWT_LEEWAY_SECONDS', 60),
];
