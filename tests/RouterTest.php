<?php

use Kite\Container\Container;
use Kite\Http\Middleware;
use Kite\Http\Request;
use Kite\Http\Response;
use Kite\Http\Router;

class TestMiddleware implements Middleware
{
    public function handle(Request $request, callable $next)
    {
        $response = $next($request);
        return $response->withHeader('X-Middleware', 'ran');
    }
}

class TestController
{
    public function show($id)
    {
        return 'user:' . $id;
    }
}

function makeRouter()
{
    return new Router(new Container());
}

return [
    'simple GET route dispatches' => function () {
        $router = makeRouter();
        $router->get('/hello', function () {
            return 'world';
        });
        $response = $router->dispatch(new Request('GET', '/hello'));
        eq(200, $response->getStatusCode(), 'status');
        eq('world', $response->getContent(), 'body');
    },

    'route parameters are injected by name' => function () {
        $router = makeRouter();
        $router->get('/users/{id}', function ($id) {
            return 'id=' . $id;
        });
        eq('id=42', $router->dispatch(new Request('GET', '/users/42'))->getContent(), 'param passed');
    },

    'optional parameter may be omitted' => function () {
        $router = makeRouter();
        $router->get('/page/{num?}', function ($num) {
            return 'num=' . var_export($num, true);
        });
        eq("num='5'", $router->dispatch(new Request('GET', '/page/5'))->getContent(), 'provided');
        $response = $router->dispatch(new Request('GET', '/page'));
        eq(200, $response->getStatusCode(), 'omitted still matches');
    },

    'where constraint restricts parameters' => function () {
        $router = makeRouter();
        $router->get('/n/{id}', function ($id) {
            return $id;
        })->where('id', '[0-9]+');
        eq('7', $router->dispatch(new Request('GET', '/n/7'))->getContent(), 'digits match');
        eq(404, $router->dispatch(new Request('GET', '/n/abc'))->getStatusCode(), 'letters rejected');
    },

    'missing route returns 404' => function () {
        $router = makeRouter();
        $router->get('/a', function () {
            return 'a';
        });
        eq(404, $router->dispatch(new Request('GET', '/nope'))->getStatusCode(), '404');
    },

    'wrong method returns 405 with Allow header' => function () {
        $router = makeRouter();
        $router->post('/thing', function () {
            return 'ok';
        });
        $response = $router->dispatch(new Request('GET', '/thing'));
        eq(405, $response->getStatusCode(), '405');
        eq('POST', $response->getHeaders()['Allow'], 'Allow header');
    },

    'group prefix applies to nested routes' => function () {
        $router = makeRouter();
        $router->group(['prefix' => 'admin'], function ($r) {
            $r->get('/dashboard', function () {
                return 'dash';
            });
        });
        eq('dash', $router->dispatch(new Request('GET', '/admin/dashboard'))->getContent(), 'prefixed route');
    },

    'group middleware wraps the route' => function () {
        $router = makeRouter();
        $router->group(['middleware' => [TestMiddleware::class]], function ($r) {
            $r->get('/mw', function () {
                return 'body';
            });
        });
        $response = $router->dispatch(new Request('GET', '/mw'));
        eq('body', $response->getContent(), 'body intact');
        eq('ran', $response->getHeaders()['X-Middleware'], 'middleware ran');
    },

    'route-level middleware also applies' => function () {
        $router = makeRouter();
        $router->get('/x', function () {
            return 'x';
        })->middleware(TestMiddleware::class);
        eq('ran', $router->dispatch(new Request('GET', '/x'))->getHeaders()['X-Middleware'], 'middleware ran');
    },

    'array responses become JSON' => function () {
        $router = makeRouter();
        $router->get('/api', function () {
            return ['ok' => true];
        });
        $response = $router->dispatch(new Request('GET', '/api'));
        eq('application/json', $response->getHeaders()['Content-Type'], 'json header');
        eq('{"ok":true}', $response->getContent(), 'json body');
    },

    'Class@method string actions resolve through the container' => function () {
        $router = makeRouter();
        $router->get('/u/{id}', 'TestController@show');
        eq('user:9', $router->dispatch(new Request('GET', '/u/9'))->getContent(), 'controller action');
    },

    'Request is injectable into actions' => function () {
        $router = makeRouter();
        $router->get('/r', function (Request $request) {
            return $request->method();
        });
        eq('GET', $router->dispatch(new Request('GET', '/r'))->getContent(), 'request injected');
    },

    'named routes generate urls' => function () {
        $router = makeRouter();
        $router->get('/u/{id}', function () {
            return 'x';
        })->name('user.show');
        eq('/u/5', $router->url('user.show', ['id' => 5]), 'url built');
    },

    'HEAD falls back to GET' => function () {
        $router = makeRouter();
        $router->get('/h', function () {
            return 'head-ok';
        });
        eq(200, $router->dispatch(new Request('HEAD', '/h'))->getStatusCode(), 'HEAD allowed');
    },
];
