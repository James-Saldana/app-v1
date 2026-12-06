<?php

namespace App\Providers;

use App\Console\GreetCommand;
use App\Greeter;
use Kite\Container\ServiceProvider;
use Kite\Http\Request;
use Kite\Http\Response;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('greeter', function () {
            return new Greeter();
        });
    }

    public function boot()
    {
        $router = $this->app->make('router');

        $router->get('/', function () {
            return Response::json(['message' => 'Hello from Kite!']);
        })->name('home');

        $router->get('/hello/{name}', function ($name) {
            return Response::json(['greeting' => $this->app->make('greeter')->greet($name)]);
        })->name('hello');

        $router->get('/whoami', function (Request $request) {
            return Response::json(['ip' => $request->ip()]);
        });

        $this->app->make('console')->add(new GreetCommand());
    }
}
