<?php

namespace Kite\Providers;

use Kite\Container\ServiceProvider;
use Kite\Session\Storage\ArrayStorage;
use Kite\Session\Storage\NativeStorage;
use Kite\Session\Store;

class SessionServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('session', function ($app) {
            $config = $app->make('config');
            $name = (string) $config->get('session.name', 'kite_session');
            $driver = (string) $config->get('session.driver', 'native');
            if ($driver === 'array') {
                $storage = new ArrayStorage();
            } else {
                $storage = new NativeStorage(
                    $name,
                    $config->get('session.files', $app->storagePath('sessions')),
                    (array) $config->get('session.options', [])
                );
            }
            return new Store($storage, $name);
        });
        $this->app->alias('session', Store::class);
    }
}
