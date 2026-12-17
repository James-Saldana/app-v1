<?php

namespace Kite\Providers;

use Kite\Container\ServiceProvider;
use Kite\View\ViewFactory;

class ViewServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('view', function ($app) {
            $config = $app->make('config');
            $paths = (array) $config->get('view.paths', []);
            if (count($paths) === 0) {
                $paths = [$app->viewPath()];
            }
            $factory = new ViewFactory($paths);
            foreach ((array) $config->get('view.shared', []) as $key => $value) {
                $factory->share($key, $value);
            }
            return $factory;
        });
        $this->app->alias('view', ViewFactory::class);
    }
}
