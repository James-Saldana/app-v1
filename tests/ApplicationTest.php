<?php

use Kite\Application;
use Kite\Container\ServiceProvider;
use Kite\Http\Request;
use Kite\Http\Response;

class RecordingProvider extends ServiceProvider
{
    public static $registered = 0;
    public static $booted = 0;

    public function register()
    {
        self::$registered++;
    }

    public function boot()
    {
        self::$booted++;
    }
}

class RouteProvider extends ServiceProvider
{
    public function boot()
    {
        $router = $this->app->make('router');
        $router->get('/ping', function () {
            return Response::json(['pong' => true]);
        });
        $router->get('/boom', function () {
            throw new RuntimeException('kaput');
        });
    }
}

function makeAppDir()
{
    $dir = sys_get_temp_dir() . '/kite_app_' . uniqid();
    mkdir($dir . '/config', 0777, true);
    file_put_contents(
        $dir . '/config/app.php',
        '<?php return ['
        . "'name' => 'TestApp', 'env' => 'testing', 'debug' => true, "
        . "'providers' => [RecordingProvider::class, RouteProvider::class], ];"
    );
    return $dir;
}

return [
    'config files are loaded from basePath/config' => function () {
        $app = new Application(makeAppDir());
        eq('TestApp', $app->make('config')->get('app.name'), 'app.name');
        eq('testing', $app->environment(), 'env');
    },

    'configured providers register and boot exactly once' => function () {
        RecordingProvider::$registered = 0;
        RecordingProvider::$booted = 0;
        $app = new Application(makeAppDir());
        $app->boot();
        $app->boot();
        eq(1, RecordingProvider::$registered, 'register called once');
        eq(1, RecordingProvider::$booted, 'boot called once despite double boot');
        ok($app->booted(), 'booted flag set');
    },

    'providers passed to the constructor are registered' => function () {
        RecordingProvider::$registered = 0;
        RecordingProvider::$booted = 0;
        $inner = new Application(sys_get_temp_dir());
        $app = new Application(sys_get_temp_dir(), [new RecordingProvider($inner)]);
        eq(1, RecordingProvider::$registered, 'extra provider registered');
    },

    'handle dispatches through the router end-to-end' => function () {
        $app = new Application(makeAppDir());
        $response = $app->handle(new Request('GET', '/ping'));
        eq(200, $response->getStatusCode(), 'status');
        eq('{"pong":true}', $response->getContent(), 'body');
    },

    'exceptions are rendered by the exception handler' => function () {
        $app = new Application(makeAppDir());
        $response = $app->handle(new Request('GET', '/boom'));
        eq(500, $response->getStatusCode(), '500 for unhandled exception');
        ok(strpos($response->getContent(), 'kaput') !== false, 'debug message shown');
    },

    'request is bound into the container during handle' => function () {
        $app = new Application(makeAppDir());
        $request = new Request('GET', '/ping');
        $app->handle($request);
        ok($app->make('request') === $request, 'request instance bound');
    },

    'core services are bound' => function () {
        $app = new Application(makeAppDir());
        ok($app->bound('router'), 'router bound');
        ok($app->bound('console'), 'console bound');
        ok($app->bound('exception.handler'), 'handler bound');
        ok($app->make('app') === $app, 'app bound');
    },
];
