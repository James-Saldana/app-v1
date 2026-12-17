<?php

use Kite\Application;
use Kite\Container\Container;
use Kite\Exceptions\AuthenticationException;
use Kite\Exceptions\HttpException;
use Kite\Exceptions\ThrottleRequestsException;
use Kite\Http\Middleware\Authenticate;
use Kite\Http\Middleware\ForceJsonResponse;
use Kite\Http\Middleware\MethodOverride;
use Kite\Http\Middleware\ThrottleRequests;
use Kite\Http\Middleware\VerifyCsrfToken;
use Kite\Http\MiddlewareResolver;
use Kite\Http\Request;
use Kite\Http\Response;
use Kite\RateLimiting\FileStore;
use Kite\RateLimiting\RateLimiter;
use Kite\Session\Storage\ArrayStorage;
use Kite\Session\Store;

class MarkerMiddleware implements \Kite\Http\Middleware
{
    public $hits = 0;

    public function handle(Request $request, callable $next)
    {
        $this->hits++;
        return $next($request);
    }
}

$noop = function ($request) {
    return new Response('ok');
};

$app = function () {
    return new Application(sys_get_temp_dir());
};

return [
    'middleware groups expand recursively' => function () {
        $resolver = new MiddlewareResolver(new Container());
        $resolver->group('web', ['first', 'second']);
        $resolver->group('all', ['web', 'third']);
        eq(['first', 'second', 'third'], $resolver->expand(['all']), 'nested groups');
        eq(['web' => ['first', 'second'], 'all' => ['web', 'third']], $resolver->getGroups(), 'groups exposed');
    },

    'middleware aliases resolve to classes with parameters' => function () {
        $container = new Container();
        $marker = new MarkerMiddleware();
        $container->instance(MarkerMiddleware::class, $marker);
        $resolver = new MiddlewareResolver($container);
        $resolver->alias('mark', MarkerMiddleware::class);

        eq(['throttle', ['10', '1']], MiddlewareResolver::parse('throttle:10,1'), 'parse name and parameters');
        $pipes = $resolver->resolve(['mark']);
        eq(1, count($pipes), 'one pipe');
        $response = $pipes[0](new Request('GET', '/x'), function () {
            return new Response('ok');
        });
        eq('ok', $response->getContent(), 'middleware passed through');
        eq(1, $marker->hits, 'middleware executed');
    },

    'method override rewrites the request method' => function () use ($noop) {
        $middleware = new MethodOverride();
        $request = new Request('POST', '/contact', [], ['_method' => 'PUT']);
        $seen = null;
        $middleware->handle($request, function ($request) use (&$seen, $noop) {
            $seen = $request->method();
            return $noop($request);
        });
        eq('PUT', $seen, 'form override');

        $header = new Request('POST', '/contact', [], [], ['X-HTTP-Method-Override' => 'DELETE']);
        $middleware->handle($header, function ($request) use (&$seen, $noop) {
            $seen = $request->method();
            return $noop($request);
        });
        eq('DELETE', $seen, 'header override');

        $get = new Request('GET', '/contact', [], ['_method' => 'PUT']);
        $middleware->handle($get, function ($request) use (&$seen, $noop) {
            $seen = $request->method();
            return $noop($request);
        });
        eq('GET', $seen, 'GET untouched');
    },

    'force json response sets the accept header' => function () use ($noop) {
        $request = new Request('POST', '/api/contact');
        $response = (new ForceJsonResponse())->handle($request, function ($request) use ($noop) {
            eq('application/json', $request->header('accept'), 'accept header set');
            ok($request->expectsJson(), 'expects json');
            return $noop($request);
        });
        eq(200, $response->getStatusCode(), 'response returned');
    },

    'throttle allows requests up to the limit and sets headers' => function () use ($noop) {
        $middleware = new ThrottleRequests(new RateLimiter(new FileStore(temp_dir('kite-rl'))));
        $request = new Request('GET', '/limited', [], [], [], ['REMOTE_ADDR' => '10.0.0.7']);

        $first = $middleware->handle($request, $noop, 2, 1);
        eq('2', $first->getHeaders()['X-RateLimit-Limit'], 'limit header');
        eq('1', $first->getHeaders()['X-RateLimit-Remaining'], 'remaining header');

        $second = $middleware->handle($request, $noop, 2, 1);
        eq('0', $second->getHeaders()['X-RateLimit-Remaining'], 'remaining decremented');

        $exception = throws(ThrottleRequestsException::class, function () use ($middleware, $request, $noop) {
            $middleware->handle($request, $noop, 2, 1);
        });
        eq(429, $exception->getStatusCode(), '429 status');
        eq('0', $exception->getHeaders()['X-RateLimit-Remaining'], 'no attempts left');
        eq('2', $exception->getHeaders()['X-RateLimit-Limit'], 'limit header on rejection');
        ok(isset($exception->getHeaders()['Retry-After']), 'retry after header');
    },

    'throttle supports named limiters' => function () use ($noop) {
        $limiter = new RateLimiter(new FileStore(temp_dir('kite-rl-named')));
        $limiter->for('api', function ($request) {
            return [1, 60];
        });
        $middleware = new ThrottleRequests($limiter);
        $request = new Request('GET', '/named', [], [], [], ['REMOTE_ADDR' => '10.0.0.8']);

        $response = $middleware->handle($request, $noop, 'api');
        eq('1', $response->getHeaders()['X-RateLimit-Limit'], 'named limit applied');
        throws(ThrottleRequestsException::class, function () use ($middleware, $request, $noop) {
            $middleware->handle($request, $noop, 'api');
        });
    },

    'throttle keys by bearer token before ip' => function () use ($noop) {
        $middleware = new ThrottleRequests(new RateLimiter(new FileStore(temp_dir('kite-rl-token'))));
        $first = new Request('GET', '/token', [], [], ['Authorization' => 'Bearer abc123'], ['REMOTE_ADDR' => '10.1.1.1']);
        $second = new Request('GET', '/token', [], [], ['Authorization' => 'Bearer abc123'], ['REMOTE_ADDR' => '10.2.2.2']);

        $middleware->handle($first, $noop, 1, 1);
        throws(ThrottleRequestsException::class, function () use ($middleware, $second, $noop) {
            $middleware->handle($second, $noop, 1, 1);
        });
    },

    'throttle throws for unknown named limiters' => function () use ($noop) {
        $middleware = new ThrottleRequests(new RateLimiter(new FileStore(temp_dir('kite-rl-unknown'))));
        throws(InvalidArgumentException::class, function () use ($middleware, $noop) {
            $middleware->handle(new Request('GET', '/x'), $noop, 'missing');
        });
    },

    'csrf passes safe methods and valid tokens' => function () use ($app, $noop) {
        $application = $app();
        $middleware = new VerifyCsrfToken($application);
        $store = new Store(new ArrayStorage());
        $store->start();

        $get = new Request('GET', '/contact');
        $get->setSession($store);
        eq('ok', $middleware->handle($get, $noop)->getContent(), 'GET is safe');

        $post = new Request('POST', '/contact', [], ['_token' => $store->token()]);
        $post->setSession($store);
        eq('ok', $middleware->handle($post, $noop)->getContent(), 'valid token');

        $header = new Request('POST', '/contact', [], [], ['X-CSRF-TOKEN' => $store->token()]);
        $header->setSession($store);
        eq('ok', $middleware->handle($header, $noop)->getContent(), 'token header');
    },

    'csrf rejects missing or mismatched tokens with 419' => function () use ($app, $noop) {
        $application = $app();
        $middleware = new VerifyCsrfToken($application);
        $store = new Store(new ArrayStorage());
        $store->start();

        $missing = new Request('POST', '/contact', [], ['name' => 'Ada']);
        $missing->setSession($store);
        $exception = throws(HttpException::class, function () use ($middleware, $missing, $noop) {
            $middleware->handle($missing, $noop);
        });
        eq(419, $exception->getStatusCode(), '419 for missing token');

        $wrong = new Request('POST', '/contact', [], ['_token' => 'nope']);
        $wrong->setSession($store);
        throws(HttpException::class, function () use ($middleware, $wrong, $noop) {
            $middleware->handle($wrong, $noop);
        });
    },

    'csrf honour wildcard exceptions' => function () use ($app, $noop) {
        $application = $app();
        $application->make('config')->set('http.csrf.except', ['api/*']);
        $middleware = new VerifyCsrfToken($application);
        $store = new Store(new ArrayStorage());
        $store->start();

        $request = new Request('POST', '/api/contact', [], ['name' => 'Ada']);
        $request->setSession($store);
        eq('ok', $middleware->handle($request, $noop)->getContent(), 'api path excepted');
    },

    'authenticate requires a session user for the web guard' => function () use ($app, $noop) {
        $application = $app();
        $middleware = new Authenticate($application);
        $store = new Store(new ArrayStorage());
        $store->start();
        $request = new Request('GET', '/account');
        $request->setSession($store);

        throws(AuthenticationException::class, function () use ($middleware, $request, $noop) {
            $middleware->handle($request, $noop);
        });

        $store->put('user_id', 7);
        eq('ok', $middleware->handle($request, $noop)->getContent(), 'authenticated user passes');
    },

    'authenticate matches the api bearer token' => function () use ($app, $noop) {
        $application = $app();
        $application->make('config')->set('auth.guards.api.token', 'secret-token');
        $middleware = new Authenticate($application);

        $valid = new Request('POST', '/api/contact', [], [], ['Authorization' => 'Bearer secret-token']);
        eq('ok', $middleware->handle($valid, $noop, 'api')->getContent(), 'valid token passes');

        $invalid = new Request('POST', '/api/contact', [], [], ['Authorization' => 'Bearer nope']);
        throws(AuthenticationException::class, function () use ($middleware, $invalid, $noop) {
            $middleware->handle($invalid, $noop, 'api');
        });

        $missing = new Request('POST', '/api/contact');
        throws(AuthenticationException::class, function () use ($middleware, $missing, $noop) {
            $middleware->handle($missing, $noop, 'api');
        });
    },
];
