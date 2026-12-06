<?php

namespace Kite\Container;

use Kite\Application;

abstract class ServiceProvider
{
    /**
     * @var \Kite\Application
     */
    protected $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function register()
    {
    }

    public function boot()
    {
    }

    /**
     * @return array<int, string>
     */
    public function provides()
    {
        return [];
    }
}
