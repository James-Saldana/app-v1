<?php

namespace Kite\Providers;

use Kite\Container\ServiceProvider;
use Kite\Exceptions\ExceptionHandler;

class ExceptionServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('exception.handler', function ($app) {
            return new ExceptionHandler($app->make('config')->get('app.debug', false), $app);
        });
        $this->app->alias('exception.handler', ExceptionHandler::class);
    }
}
