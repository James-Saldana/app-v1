<?php

namespace App\Providers;

use App\Support\ContactLog;
use Kite\Container\ServiceProvider;
use Kite\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(ContactLog::class, function ($app) {
            return new ContactLog($app->storagePath('logs/contact.log'));
        });
    }

    public function boot()
    {
        $this->app->make('ratelimit')->for('api', function (Request $request) {
            return [60, 60];
        });

        $router = $this->app->make('router');

        require $this->app->basePath('routes/web.php');
        require $this->app->basePath('routes/api.php');
    }
}
