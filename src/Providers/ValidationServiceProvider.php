<?php

namespace Kite\Providers;

use Kite\Container\ServiceProvider;
use Kite\Validation\Factory;

class ValidationServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('validator', function () {
            return new Factory();
        });
        $this->app->alias('validator', Factory::class);
    }
}
