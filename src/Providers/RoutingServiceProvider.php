<?php

namespace Kite\Providers;

use Kite\Container\ServiceProvider;
use Kite\Http\Router;
use Kite\Routing\Redirector;

class RoutingServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('router', function ($app) {
            return new Router($app);
        });
        $this->app->alias('router', Router::class);

        $this->app->singleton('redirect', function ($app) {
            return new Redirector($app);
        });
        $this->app->alias('redirect', Redirector::class);
    }
}
