<?php

namespace App\Http;

use Kite\Foundation\Http\Kernel as HttpKernel;
use Kite\Http\Middleware\MethodOverride;
use Kite\Http\Middleware\ForceJsonResponse;
use Kite\Http\Middleware\ShareErrorsFromSession;
use Kite\Http\Middleware\StartSession;
use Kite\Http\Middleware\VerifyCsrfToken;

class Kernel extends HttpKernel
{
    protected $middleware = [
        MethodOverride::class,
    ];

    protected $middlewareGroups = [
        'web' => [
            StartSession::class,
            ShareErrorsFromSession::class,
            VerifyCsrfToken::class,
        ],
        'api' => [
            ForceJsonResponse::class,
        ],
    ];
}
