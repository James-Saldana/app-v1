<?php

use Kite\Support\Env;

return [
    'name' => Env::get('APP_NAME', 'Kite Contact Us'),
    'env' => Env::get('APP_ENV', 'local'),
    'debug' => Env::get('APP_DEBUG', true),
    'key' => Env::get('APP_KEY', ''),
    'kernel' => \App\Http\Kernel::class,
    'providers' => [
        \App\Providers\AppServiceProvider::class,
    ],
];
