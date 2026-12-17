<?php

namespace Kite\Providers;

use Kite\Container\ServiceProvider;
use Kite\RateLimiting\FileStore;
use Kite\RateLimiting\RateLimiter;

class RateLimitingServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('ratelimit', function ($app) {
            $path = $app->make('config')->get('ratelimit.path', $app->storagePath('ratelimit'));
            return new RateLimiter(new FileStore($path));
        });
        $this->app->alias('ratelimit', RateLimiter::class);
    }
}
