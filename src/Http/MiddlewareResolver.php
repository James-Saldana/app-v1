<?php

namespace Kite\Http;

use InvalidArgumentException;
use Kite\Container\Container;

class MiddlewareResolver
{
    /**
     * @var \Kite\Container\Container
     */
    protected $container;

    /**
     * @var array<string, array<int, string>>
     */
    protected $groups = [];

    /**
     * @var array<string, string>
     */
    protected $aliases = [];

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * @param string $name
     * @param array<int, string> $middleware
     * @return $this
     */
    public function group($name, array $middleware)
    {
        $this->groups[$name] = $middleware;
        return $this;
    }

    /**
     * @param array<string, array<int, string>> $groups
     * @return $this
     */
    public function groups(array $groups)
    {
        foreach ($groups as $name => $middleware) {
            $this->group($name, $middleware);
        }
        return $this;
    }

    /**
     * @param string $alias
     * @param string $class
     * @return $this
     */
    public function alias($alias, $class)
    {
        $this->aliases[$alias] = $class;
        return $this;
    }

    /**
     * @param array<string, string> $aliases
     * @return $this
     */
    public function aliases(array $aliases)
    {
        foreach ($aliases as $alias => $class) {
            $this->alias($alias, $class);
        }
        return $this;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function getGroups()
    {
        return $this->groups;
    }

    /**
     * @return array<string, string>
     */
    public function getAliases()
    {
        return $this->aliases;
    }

    /**
     * @param array<int, string|object> $names
     * @return array<int, string|object>
     */
    public function expand(array $names)
    {
        $expanded = [];
        foreach ($names as $name) {
            if (is_string($name) && isset($this->groups[$name])) {
                foreach ($this->expand($this->groups[$name]) as $grouped) {
                    $expanded[] = $grouped;
                }
                continue;
            }
            $expanded[] = $name;
        }
        return $expanded;
    }

    /**
     * @param array<int, string|object> $names
     * @return array<int, callable>
     */
    public function resolve(array $names)
    {
        $resolved = [];
        foreach ($this->expand($names) as $name) {
            $resolved[] = $this->resolveOne($name);
        }
        return $resolved;
    }

    /**
     * @param string|object $name
     * @return callable
     */
    public function resolveOne($name)
    {
        if (is_object($name)) {
            if (!method_exists($name, 'handle')) {
                throw new InvalidArgumentException('Middleware [' . get_class($name) . '] must define a handle() method.');
            }
            return function (Request $request, callable $next) use ($name) {
                return $name->handle($request, $next);
            };
        }
        if (!is_string($name) || $name === '') {
            throw new InvalidArgumentException('Middleware must be a class name, alias or object.');
        }
        $parsed = static::parse($name);
        $class = isset($this->aliases[$parsed[0]]) ? $this->aliases[$parsed[0]] : $parsed[0];
        if (isset($this->groups[$class])) {
            throw new InvalidArgumentException("Middleware group [{$class}] cannot be resolved as a single middleware.");
        }
        $middleware = $this->container->make($class);
        if (!is_object($middleware) || !method_exists($middleware, 'handle')) {
            throw new InvalidArgumentException("Middleware [{$class}] must be an object with a handle() method.");
        }
        $parameters = $parsed[1];
        return function (Request $request, callable $next) use ($middleware, $parameters) {
            return $middleware->handle($request, $next, ...$parameters);
        };
    }

    /**
     * @param string $name
     * @return array{0: string, 1: array<int, string>}
     */
    public static function parse($name)
    {
        if (strpos($name, ':') === false) {
            return [trim($name), []];
        }
        $segments = explode(':', $name, 2);
        return [trim($segments[0]), array_map('trim', explode(',', $segments[1]))];
    }
}
