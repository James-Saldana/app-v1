<?php

use Kite\Support\Env;

return [
    'driver' => Env::get('SESSION_DRIVER', 'native'),
    'name' => 'kite_session',
    'files' => dirname(__DIR__) . '/storage/sessions',
    'options' => [
        'lifetime' => 120,
        'path' => '/',
        'same_site' => 'Lax',
        'http_only' => true,
        'secure' => false,
    ],
];
