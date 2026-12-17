<?php

namespace Kite\Http;

use InvalidArgumentException;
use Kite\Container\Container;
use Kite\Exceptions\HttpException;

class Router
{
    /**
     * @var \Kite\Container\Container
     */
    protected $container;

    /**
     * @var array<int, Route>
     */
    protected $routes = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    protected $groupStack = [];

    /**
     * @var \Kite\Http\MiddlewareResolver
     */
    protected $middlewareResolver;

    /**
     * @var bool
     */
    protected $throwHttpExceptions = false;

    public function __construct(Container $container, ?MiddlewareResolver $middlewareResolver = null)
    {
        $this->container = $container;
        $this->middlewareResolver = $middlewareResolver !== null ? $middlewareResolver : new MiddlewareResolver($container);
    }

    /**
     * @param \Kite\Http\MiddlewareResolver $middlewareResolver
     * @return $this
     */
    public function setMiddlewareResolver(MiddlewareResolver $middlewareResolver)
    {
        $this->middlewareResolver = $middlewareResolver;
        return $this;
    }

    /**
     * @return \Kite\Http\MiddlewareResolver
     */
    public function middlewareResolver()
    {
        return $this->middlewareResolver;
    }

    /**
     * @param bool $throw
     * @return $this
     */
    public function throwHttpExceptions($throw = true)
    {
        $this->throwHttpExceptions = (bool) $throw;
        return $this;
    }

    /**
     * @param string $uri
     * @param mixed $action
     * @return Route
     */
    public function get($uri, $action)
    {
        return $this->addRoute(['GET', 'HEAD'], $uri, $action);
    }

    public function post($uri, $action)
    {
        return $this->addRoute(['POST'], $uri, $action);
    }

    public function put($uri, $action)
    {
        return $this->addRoute(['PUT'], $uri, $action);
    }

    public function patch($uri, $action)
    {
        return $this->addRoute(['PATCH'], $uri, $action);
    }

    public function delete($uri, $action)
    {
        return $this->addRoute(['DELETE'], $uri, $action);
    }

    public function options($uri, $action)
    {
        return $this->addRoute(['OPTIONS'], $uri, $action);
    }

    public function any($uri, $action)
    {
        return $this->addRoute(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], $uri, $action);
    }

    /**
     * @param array<int, string> $methods
     * @param string $uri
     * @param mixed $action
     * @return Route
     */
    public function match(array $methods, $uri, $action)
    {
        return $this->addRoute($methods, $uri, $action);
    }

    /**
     * @param array<string, mixed> $attributes Supports "prefix" and "middleware".
     * @param callable $callback
     */
    public function group(array $attributes, callable $callback)
    {
        $this->groupStack[] = $attributes;
        try {
            $callback($this);
        } finally {
            array_pop($this->groupStack);
        }
    }

    /**
     * @return array<int, Route>
     */
    public function routes()
    {
        return $this->routes;
    }

    /**
     * @param string $name
     * @param array<string, string> $parameters
     * @return string
     */
    public function url($name, array $parameters = [])
    {
        foreach ($this->routes as $route) {
            if ($route->name === $name) {
                $uri = $route->uri;
                foreach ($parameters as $key => $value) {
                    $uri = preg_replace('#\{' . preg_quote($key, '#') . '\??\}#', (string) $value, $uri);
                }
                return $uri;
            }
        }
        throw new InvalidArgumentException("Route [{$name}] is not defined.");
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function dispatch(Request $request)
    {
        $path = $request->path();
        $method = $request->method();
        $allowed = [];
        foreach ($this->routes as $route) {
            $parameters = [];
            if (!$route->matchesPath($path, $parameters)) {
                continue;
            }
            if (!$route->allowsMethod($method)) {
                $allowed = array_merge($allowed, $route->methods);
                continue;
            }
            return $this->runRoute($route, $request, $parameters);
        }
        if (count($allowed) > 0) {
            $headers = ['Allow' => implode(', ', array_unique($allowed))];
            if ($this->throwHttpExceptions) {
                throw new HttpException(405, 'Method Not Allowed', $headers);
            }
            return new Response('Method Not Allowed', 405, $headers);
        }
        if ($this->throwHttpExceptions) {
            throw new HttpException(404, 'Not Found');
        }
        return new Response('Not Found', 404);
    }

    /**
     * @param array<int, string> $methods
     * @param string $uri
     * @param mixed $action
     * @return Route
     */
    protected function addRoute(array $methods, $uri, $action)
    {
        $route = new Route($methods, $this->prefixUri($uri), $action);
        $middleware = $this->gatherMiddleware();
        if (count($middleware) > 0) {
            $route->middleware($middleware);
        }
        $this->routes[] = $route;
        return $route;
    }

    /**
     * @param string $uri
     * @return string
     */
    protected function prefixUri($uri)
    {
        $prefix = '';
        foreach ($this->groupStack as $group) {
            if (isset($group['prefix'])) {
                $prefix .= '/' . trim($group['prefix'], '/');
            }
        }
        $full = trim($prefix . '/' . trim($uri, '/'), '/');
        return $full === '' ? '/' : '/' . $full;
    }

    /**
     * @return array<int, string>
     */
    protected function gatherMiddleware()
    {
        $middleware = [];
        foreach ($this->groupStack as $group) {
            if (isset($group['middleware'])) {
                foreach ((array) $group['middleware'] as $item) {
                    $middleware[] = $item;
                }
            }
        }
        return $middleware;
    }

    /**
     * @param Route $route
     * @param Request $request
     * @param array<string, string> $parameters
     * @return Response
     */
    protected function runRoute(Route $route, Request $request, array $parameters)
    {
        $destination = function (Request $request) use ($route, $parameters) {
            $parameters['request'] = $request;
            return $this->toResponse($this->container->call($route->action, $parameters));
        };
        $pipes = $this->middlewareResolver->resolve($route->middleware);
        return (new Pipeline($this->container))->send($request)->through($pipes)->then($destination);
    }

    /**
     * @param mixed $response
     * @return Response
     */
    protected function toResponse($response)
    {
        if ($response instanceof Response) {
            return $response;
        }
        if (is_array($response)) {
            return Response::json($response);
        }
        if ($response === null) {
            return new Response('');
        }
        if (is_object($response) && method_exists($response, '__toString')) {
            return new Response((string) $response);
        }
        return new Response(is_scalar($response) ? (string) $response : json_encode($response));
    }
}
