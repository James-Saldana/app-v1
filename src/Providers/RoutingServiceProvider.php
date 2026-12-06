<?php

namespace Kite\Providers;

use Kite\Container\ServiceProvider;
use Kite\Http\Router;

class RoutingServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('router', function ($app) {
            return new Router($app);
        });
        $this->app->alias('router', Router::class);
    }
}
