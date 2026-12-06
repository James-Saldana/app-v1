<?php

namespace Kite\Providers;

use Kite\Console\Application as ConsoleApplication;
use Kite\Container\ServiceProvider;

class ConsoleServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('console', function ($app) {
            $console = new ConsoleApplication($app);
            foreach ((array) $app->make('config')->get('console.commands', []) as $command) {
                $console->add(is_string($command) ? $app->make($command) : $command);
            }
            return $console;
        });
        $this->app->alias('console', ConsoleApplication::class);
    }
}
