<?php

namespace Kite;

use InvalidArgumentException;
use Kite\Config\Repository;
use Kite\Container\Container;
use Kite\Container\ServiceProvider;
use Kite\Foundation\Http\Kernel;
use Kite\Http\Request;
use Kite\Http\Response;
use Kite\Providers\ConsoleServiceProvider;
use Kite\Providers\ExceptionServiceProvider;
use Kite\Providers\RateLimitingServiceProvider;
use Kite\Providers\RoutingServiceProvider;
use Kite\Providers\SessionServiceProvider;
use Kite\Providers\ValidationServiceProvider;
use Kite\Providers\ViewServiceProvider;
use Throwable;

class Application extends Container
{
    const VERSION = '1.0.0';

    /**
     * @var string
     */
    protected $basePath;

    /**
     * @var array<int, string>
     */
    protected $coreProviders = [
        ExceptionServiceProvider::class,
        RoutingServiceProvider::class,
        SessionServiceProvider::class,
        ViewServiceProvider::class,
        ValidationServiceProvider::class,
        RateLimitingServiceProvider::class,
        ConsoleServiceProvider::class,
    ];

    /**
     * @var array<int, ServiceProvider>
     */
    protected $serviceProviders = [];

    /**
     * @var bool
     */
    protected $booted = false;

    /**
     * @param string|null $basePath
     * @param array<int, string|ServiceProvider> $providers
     */
    public function __construct($basePath = null, array $providers = [])
    {
        $this->basePath = $basePath !== null ? rtrim($basePath, '/\\') : (getcwd() ?: '.');
        $this->registerBaseBindings();
        $this->loadConfiguration();
        foreach ($this->coreProviders as $provider) {
            $this->register($provider);
        }
        foreach ((array) $this->make('config')->get('app.providers', []) as $provider) {
            $this->register($provider);
        }
        foreach ($providers as $provider) {
            $this->register($provider);
        }
    }

    protected function registerBaseBindings()
    {
        $this->instance('app', $this);
        $this->instance(Container::class, $this);
        $this->instance(Application::class, $this);
        $this->instance('config', new Repository());
        Container::setInstance($this);
    }

    protected function loadConfiguration()
    {
        $dir = $this->basePath . '/config';
        if (!is_dir($dir)) {
            return;
        }
        $config = $this->make('config');
        foreach (glob($dir . '/*.php') as $file) {
            $config->set(basename($file, '.php'), require $file);
        }
    }

    /**
     * @param string|ServiceProvider $provider
     * @return ServiceProvider
     */
    public function register($provider)
    {
        if (is_string($provider)) {
            $provider = new $provider($this);
        }
        if (!$provider instanceof ServiceProvider) {
            throw new InvalidArgumentException('A provider must be a class name or a ServiceProvider instance.');
        }
        $provider->register();
        $this->serviceProviders[] = $provider;
        if ($this->booted) {
            $provider->boot();
        }
        return $provider;
    }

    public function boot()
    {
        if ($this->booted) {
            return;
        }
        foreach ($this->serviceProviders as $provider) {
            $provider->boot();
        }
        $this->booted = true;
    }

    /**
     * @return bool
     */
    public function booted()
    {
        return $this->booted;
    }

    /**
     * @param string|null $path
     * @return string
     */
    public function basePath($path = null)
    {
        if ($path === null) {
            return $this->basePath;
        }
        return $this->basePath . '/' . ltrim($path, '/');
    }

    /**
     * @param string|null $path
     * @return string
     */
    public function storagePath($path = null)
    {
        return $this->basePath('storage' . ($path !== null ? '/' . ltrim($path, '/') : ''));
    }

    /**
     * @param string|null $path
     * @return string
     */
    public function viewPath($path = null)
    {
        return $this->basePath('views' . ($path !== null ? '/' . ltrim($path, '/') : ''));
    }

    /**
     * @return string
     */
    public function environment()
    {
        return $this->make('config')->get('app.env', 'production');
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function handle(Request $request)
    {
        $this->instance('request', $request);
        $this->instance(Request::class, $request);
        $this->boot();
        $kernel = $this->httpKernel();
        try {
            $response = $kernel->handle($request);
        } catch (Throwable $e) {
            $handler = $this->make('exception.handler');
            $handler->report($e);
            $response = $handler->render($request, $e);
        }
        $kernel->terminate($request, $response);
        return $response;
    }

    /**
     * @return \Kite\Foundation\Http\Kernel
     */
    public function httpKernel()
    {
        if (!$this->bound('http.kernel')) {
            $kernel = $this->make('config')->get('app.kernel', Kernel::class);
            $this->singleton('http.kernel', function ($app) use ($kernel) {
                return new $kernel($app);
            });
        }
        return $this->make('http.kernel');
    }

    /**
     * @param Request|null $request
     */
    public function run(Request $request = null)
    {
        if ($request === null) {
            $request = Request::capture();
        }
        $this->handle($request)->send();
    }

    /**
     * @return \Kite\Console\Application
     */
    public function console()
    {
        $this->boot();
        return $this->make('console');
    }
}
