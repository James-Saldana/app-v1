# Kite

Kite is a lightweight, zero-dependency PHP framework (PHP 7.4+) whose core
extension mechanism is the **service provider** pattern. It borrows the ideas
that make frameworks like Laravel and CakePHP pleasant — a DI container,
service providers, a expressive router, and a console kernel — in a small,
readable codebase (well under 5k LOC, excluding tests and examples).

## Requirements

- PHP 7.4 or newer
- No Composer packages required; a plain PSR-4 autoloader is included

## Installation

```bash
git clone <this-repo> my-app
cd my-app
```

Or with Composer:

```bash
composer require kite/framework
```

## Quick start

`public/index.php`:

```php
<?php

require dirname(__DIR__) . '/autoload.php';

$app = new \Kite\Application(dirname(__DIR__));
$app->run();
```

`config/app.php`:

```php
<?php

return [
    'name' => 'My App',
    'env' => 'local',
    'debug' => true,
    'providers' => [
        \App\Providers\AppServiceProvider::class,
    ],
];
```

`app/Providers/AppServiceProvider.php`:

```php
<?php

namespace App\Providers;

use Kite\Container\ServiceProvider;
use Kite\Http\Response;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Bind services into the container.
        $this->app->singleton('greeter', function () {
            return new \App\Greeter();
        });
    }

    public function boot()
    {
        // Register routes once every provider has been registered.
        $router = $this->app->make('router');

        $router->get('/hello/{name}', function ($name) {
            return Response::json(['greeting' => $this->app->make('greeter')->greet($name)]);
        })->name('hello');
    }
}
```

Run it:

```bash
php -S localhost:8000 -t examples/hello-world/public
curl http://localhost:8000/hello/Ada
# {"greeting":"Hello, Ada!"}
```

See [`examples/hello-world`](examples/hello-world) for a complete runnable app.

## The container

`Kite\Application` **is** the container (`Kite\Container\Container`), so the
application object can resolve anything bound into it:

```php
$app->bind('cache', function ($app) { return new Cache(); });
$app->singleton('db', Database::class);          // one shared instance
$app->instance('config', $config);                // ready-made instance
$app->alias('cache', 'cache.store');              // aliases

$app->make('cache');                              // resolve
$app['cache'];                                    // ArrayAccess works too
$app->call(function (\Kite\Http\Request $request, $id) {
    // class hints are auto-wired, scalars come from the parameters array
}, ['id' => 5]);
```

`Container::call()` understands closures, `[object|class, 'method']` arrays,
`'Class@method'` strings, and plain function names — the router uses it to
invoke your route actions.

## Service providers

Providers are registered in `config/app.php` under `app.providers` (or passed
to the `Application` constructor). Lifecycle:

1. **`register()`** — called immediately when the provider is registered. Bind
   services here.
2. **`boot()`** — called once after *all* providers are registered. Register
   routes, commands, event listeners here; every binding is guaranteed to exist.

```php
class BillingServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('billing', function ($app) {
            return new BillingClient($app->make('config')->get('services.billing.key'));
        });
    }

    public function boot()
    {
        $this->app->make('router')->post('/webhooks/billing', 'BillingController@webhook');
    }
}
```

The framework's own features ship as providers too
(`Kite\Providers\ExceptionServiceProvider`, `RoutingServiceProvider`,
`ConsoleServiceProvider`), so extending the core is exactly the same as
extending your app.

## Routing

```php
$router = $app->make('router');

$router->get('/users/{id}', $action);                 // parameters by name
$router->get('/page/{num?}', $action);                // optional parameter
$router->post('/users', $action);
$router->match(['GET', 'POST'], '/form', $action);
$router->any('/catch-all', $action);

$route->where('id', '[0-9]+');                        // regex constraint
$route->name('users.show');
$router->url('users.show', ['id' => 5]);              // "/users/5"

$router->group(['prefix' => 'admin', 'middleware' => [AuthMiddleware::class]], function ($router) {
    $router->get('/dashboard', $action);
});

$router->get('/x', $action)->middleware(OtherMiddleware::class);
```

Actions may be closures, `'Controller@method'` strings, or
`[Controller::class, 'method']` arrays. Return values are converted to
responses automatically: strings become plain responses, arrays become JSON,
`Kite\Http\Response` instances pass through untouched.

### Middleware

```php
use Kite\Http\Middleware;
use Kite\Http\Request;

class AuthMiddleware implements Middleware
{
    public function handle(Request $request, callable $next)
    {
        if ($request->header('authorization') === null) {
            return new \Kite\Http\Response('Unauthorized', 401);
        }
        return $next($request);
    }
}
```

Middleware classes are resolved through the container, so constructor
injection works.

## HTTP objects

```php
$request->method();            // GET
$request->path();              // /users/5
$request->query('q');          // $_GET
$request->post('name');        // $_POST
$request->input('email');      // query + body merged
$request->header('accept');    // case-insensitive
$request->isMethod('POST');
$request->isAjax();
$request->ip();

return \Kite\Http\Response::json(['ok' => true], 201);
```

Unmatched paths return `404`; a path that exists with the wrong method returns
`405` with an `Allow` header. Throw `Kite\Exceptions\HttpException` to short
-circuit with a specific status code.

## Console

`bin/kite`:

```php
#!/usr/bin/env php
<?php

require dirname(__DIR__) . '/autoload.php';

$app = new \Kite\Application(dirname(__DIR__));
exit($app->console()->run($argv));
```

Commands use a signature DSL:

```php
use Kite\Console\Command;

class GreetCommand extends Command
{
    // {arg} required, {arg?} optional, {arg=Default} default value,
    // {--flag} boolean option, {--opt=default} valued option,
    // " : description" suffix is ignored by the parser.
    protected $signature = 'greet {name=World : Who to greet} {--shout : Shout it}';
    protected $description = 'Greet someone';

    public function handle()
    {
        $msg = $this->app->make('greeter')->greet($this->argument('name'));
        $this->info($this->option('shout') ? strtoupper($msg) : $msg);
        return 0; // exit code
    }
}
```

Register commands from a provider's `boot()` via `$this->app->make('console')->add(new GreetCommand())`,
or list class names under `console.commands` in any config file.

## Configuration

Every PHP file in `config/` is loaded and keyed by file name; access values with
dot notation:

```php
$app->make('config')->get('app.env', 'production');
$app->make('config')->set('app.timezone', 'UTC');
```

## Testing

A tiny dependency-free runner is included:

```bash
php tests/run.php        # or: composer test
```

Each `tests/*Test.php` file returns an array of `name => closure` tests.

## Layout

```
src/
├── Application.php               Kernel: container + provider lifecycle + HTTP/console entry points
├── Container/                    DI container, ServiceProvider base, exceptions
├── Config/Repository.php         Dot-notation config store
├── Console/                      Command (signature DSL), console Application, Output
├── Exceptions/                   ExceptionHandler, HttpException
├── Http/                         Request, Response, Router, Route, Middleware contract
├── Providers/                    Core providers (routing, console, exceptions)
└── Support/                      Arr and Str helpers
examples/hello-world/             Runnable demo app
tests/                            Dependency-free test suite
```

## License

MIT — see [LICENSE](LICENSE).
