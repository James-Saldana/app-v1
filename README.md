# Kite

Kite is a lightweight, zero-dependency PHP framework (PHP 7.4+) whose core
extension mechanism is the **service provider** pattern. It borrows the ideas
that make frameworks like Laravel and CakePHP pleasant — a DI container,
service providers, an expressive router, an HTTP kernel with middleware groups,
sessions with flash data, validation and form requests, file-based rate
limiting, and a console kernel — in a small, readable codebase (well under 5k
LOC, excluding tests and examples).

## Requirements

- PHP 7.4 or newer (PHP 8.2 recommended)
- No Composer packages required; a plain PSR-4 autoloader is included

A complete web + API application lives in
[`examples/contact-us`](examples/contact-us): a "Contact Us" form with CSRF,
flash messages, validation, throttling and a Bearer-token JSON endpoint.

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

### Middleware groups, aliases and parameters

The HTTP kernel resolves middleware from three places, outermost first:
**global** middleware (`$middleware`), then the route's **group** middleware
(`web`, `api`, ...), then **route** middleware. Groups and aliases live in the
kernel:

```php
class Kernel extends \Kite\Foundation\Http\Kernel
{
    protected $middleware = [MethodOverride::class];

    protected $middlewareGroups = [
        'web' => [StartSession::class, ShareErrorsFromSession::class, VerifyCsrfToken::class],
        'api' => [ForceJsonResponse::class],
    ];

    protected $middlewareAliases = [
        'auth' => Authenticate::class,
        'throttle' => ThrottleRequests::class,
    ];
}
```

Middleware may be referenced by class name, by alias, or with colon-separated
parameters (`throttle:10,1`, `auth:api`). Parameters are passed to `handle()`
after the request and next callable:

```php
$router->group(['prefix' => 'api', 'middleware' => 'api'], function ($router) {
    $router->post('/contact', 'Api\ContactController@store')
        ->middleware(['auth:api', 'throttle:api']);
});
```

Bundled middleware: `MethodOverride`, `StartSession`, `VerifyCsrfToken`,
`ShareErrorsFromSession`, `ForceJsonResponse`, `ThrottleRequests` and
`Authenticate`.

## Sessions, flash data and old input

`Kite\Session\Store` wraps the session with Laravel-style flash semantics and
is available as `session()` or `$app->make('session')`. Storage is pluggable:
`NativeStorage` (PHP sessions) or `ArrayStorage` for tests.

```php
session()->put('cart', ['sku-1']);          // persisted
session()->flash('status', 'Saved!');       // this request and the next one
session()->now('banner', 'Only right now'); // this request only
session()->keep(['status']);                // extend a flash by one request
session()->reflash();                       // keep every old flash value
session()->getOldInput('email');            // input flashed by a failed form
```

Flash data ages when the response is sent, so a status flashed during a
redirect shows exactly once. `StartSession` also creates the session `_token`
used by CSRF verification and records the previous URL for redirects.

## Validation and form requests

```php
$validator = $app->make('validator')->make($request->all(), [
    'name' => 'required|string|min:2|max:100',
    'email' => 'required|email',
    'message' => 'required|min:10',
]);

if ($validator->fails()) {
    // $validator->errors() is a MessageBag
}

$validator->validate();   // throws ValidationException on failure
$validator->validated();  // only the keys with rules
```

Rules: `required`, `email`, `min:n`, `max:n`, `string`, `numeric`, `integer`,
`boolean`, `confirmed`, `in:a,b`, plus `nullable` and `sometimes`.

`Kite\Foundation\Http\FormRequest` turns rules into a class. Type-hint it in a
controller method and the container validates it before the action runs, so
controllers stay free of try/catch:

```php
class ContactRequest extends FormRequest
{
    public function authorize() { return true; }

    public function rules()
    {
        return [
            'name' => 'required|min:2',
            'email' => 'required|email',
            'message' => 'required|min:10',
        ];
    }

    public function messages() { return ['message.min' => 'Tell us a little more.']; }
    public function attributes() { return ['name' => 'full name']; }
}

class ContactController
{
    public function store(ContactRequest $request)
    {
        $data = $request->validated();
        return redirect()->route('contact.show')->with('status', 'Thanks!');
    }
}
```

## Rate limiting

`Kite\RateLimiting\FileStore` keeps counters in `storage/ratelimit` with
`flock()` so no extension or service is needed.

```php
$app->make('ratelimit')->for('api', function ($request) {
    return [60, 60];   // 60 attempts per 60 seconds
});

$router->post('/contact', $action)->middleware('throttle:10,1'); // 10 per minute
```

`ThrottleRequests` keys counters by Bearer token when present, otherwise by IP,
and adds `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `X-RateLimit-Reset` and
`Retry-After` headers. Rejections are 429 responses carrying the same headers.

## Authentication

```php
$router->post('/api/contact', $action)->middleware('auth:api');
```

`auth:api` compares the request's `Authorization: Bearer <token>` header with
`API_TOKEN` (or `auth.guards.api.token` in config) using a constant-time
comparison. `auth` without a guard checks the session for a `user_id`. Failures
throw `AuthenticationException`, rendered as 401 JSON for API requests or a
redirect for web requests.

## Errors and error views

`ExceptionHandler` centralises rendering:

| Exception | Web | JSON |
| --- | --- | --- |
| `ValidationException` | 302 back with `errors` and `_old_input` | 422 with `message` and `errors` |
| `AuthenticationException` | redirect (or 401) | 401 |
| `HttpException` 404/419/429/... | status + `views/errors/{status}.php` | `{"message": ...}` |
| any other `Throwable` | 500 + `views/errors/500.php` | 500 with debug details when `APP_DEBUG` |

Error views fall back to `views/errors/generic.php`, and debug output (class,
message, file, trace) is included only when `app.debug` is enabled.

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

## Example: Contact Us (web + API)

[`examples/contact-us`](examples/contact-us) is a complete application with the
Laravel-style layout `public/`, `bootstrap/`, `config/`, `src/`, `views/` and
`storage/`, served by `bootstrap/app.php` and `App\Http\Kernel`:

```bash
cp examples/contact-us/.env.example examples/contact-us/.env
php -S 127.0.0.1:8000 -t examples/contact-us/public examples/contact-us/public/index.php
```

Web form: <http://127.0.0.1:8000/contact> — CSRF protected, validates on the
server, redirects back with errors and old input, and flashes a status on
success (aged out after one request).

```bash
curl -X POST http://127.0.0.1:8000/api/contact \
  -H 'Authorization: Bearer local-api-token' \
  -H 'Content-Type: application/json' \
  -d '{"name":"Ada","email":"ada@example.com","message":"Hello from the API!"}'
# 201 {"message":"Contact message received.","data":{...}}
```

The API route uses the `api` middleware group, `auth:api`, the named `api`
throttle limiter and returns 422 JSON validation errors.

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

Each `tests/*Test.php` file returns an array of `name => closure` tests. The
suite covers sessions and flash aging, validation, form requests, middleware
resolution, CSRF, throttling, and the Contact Us web/API flows end to end.

## Layout

```
src/
├── Application.php               Kernel: container + provider lifecycle + HTTP/console entry points
├── Container/                    DI container, ServiceProvider base, exceptions
├── Config/Repository.php         Dot-notation config store
├── Console/                      Command (signature DSL), console Application, Output
├── Exceptions/                   ExceptionHandler, Http/Validation/Auth exceptions
├── Foundation/Http/              HTTP kernel (global + group + route middleware) and FormRequest
├── Http/                         Request, Response, RedirectResponse, Router, Route,
│                                 Pipeline, MiddlewareResolver, Middleware/
├── Providers/                    Core providers (routing, sessions, views, validation,
│                                 rate limiting, console, exceptions)
├── RateLimiting/                 FileStore and RateLimiter
├── Routing/Redirector.php        to()/back()/route() redirects
├── Session/                      Store (flash, now, keep, reflash) and storage adapters
├── Support/                      Arr, Str, Env, MessageBag and global helpers
├── Validation/                   Validator, ValidationException, Factory
└── View/                         View and ViewFactory
examples/hello-world/             Minimal demo app
examples/contact-us/              Web + API Contact Us app (public, bootstrap, config,
                                  src, routes, views, storage)
tests/                            Dependency-free test suite
```

## License

MIT — see [LICENSE](LICENSE).
