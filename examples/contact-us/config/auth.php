<?php

use Kite\Support\Env;

return [
    'guards' => [
        'web' => [
            'driver' => 'session',
            'key' => 'user_id',
        ],
        'api' => [
            'driver' => 'token',
            'token' => Env::get('API_TOKEN', ''),
        ],
    ],
];
