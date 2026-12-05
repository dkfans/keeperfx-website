<?php

/**
 * Session configuration.
 */
return [
    // Time-to-live in seconds
    'ttl' => 43200, // 12 hours

    // Cookie settings
    'cookie' => [
        'name'     => 'kfx_session',
        'lifetime' => 0, // 0 = expire when browser closes
        'path'     => '/',
        'domain'   => '',
        'secure'   => false, // Set true in production (HTTPS)
        'httponly' => true,
        'samesite' => 'Lax',
    ],
];
