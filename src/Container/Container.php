<?php

namespace Kite\Container;

use ArrayAccess;
use Closure;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use Kite\Foundation\Http\FormRequest;
use ReflectionNamedType;
use ReflectionParameter;

class Container implements ArrayAccess
{
    /**
     * @var static|null
     */
    protected static $instance;


    /**
     * @var array<string, array{concrete: mixed, shared: bool}>
     */
    protected $bindings = [];

    /**
     * @var array<string, object>
     */
    protected $instances = [];

    /**
     * @var array<string, string>
     */
    protected $aliases = [];

    /**
     * @param string $abstract
     * @param mixed $concrete
     * @param bool $shared
     */
    public function bind($abstract, $concrete = null, $shared = false)
    {
        $abstract = $this->normalize($abstract);
        if ($concrete === null) {
            $concrete = $abstract;
        }
        $this->bindings[$abstract] = ['concrete' => $concrete, 'shared' => $shared];
        unset($this->instances[$abstract]);
    }

    /**
     * @param string $abstract
     * @param mixed $concrete
     */
    public function singleton($abstract, $concrete = null)
    {
        $this->bind($abstract, $concrete, true);
    }

    /**
     * @param string $abstract
     * @param object $instance
     */
    public function instance($abstract, $instance)
    {
        $this->instances[$this->normalize($abstract)] = $instance;
    }

    /**
     * @param string $abstract
     * @return bool
     */
    public function bound($abstract)
    {
        $abstract = $this->normalize($abstract);
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]);
    }

    /**
     * @param string $abstract
     * @param string $alias
     */
    public function alias($abstract, $alias)
    {
        $this->aliases[$alias] = $abstract;
    }

    /**
     * @param string $abstract
     * @param array<string, mixed> $parameters
     * @return mixed
     */
    public function make($abstract, array $parameters = [])
    {
        $abstract = $this->normalize($abstract);
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }
        $binding = isset($this->bindings[$abstract]) ? $this->bindings[$abstract] : null;
        $concrete = $binding !== null ? $binding['concrete'] : $abstract;
        $object = $this->resolve($concrete, $parameters);
        if ($binding !== null && $binding['shared']) {
            $this->instances[$abstract] = $object;
        }
        return $object;
    }

    /**
     * @param mixed $concrete
     * @param array<string, mixed> $parameters
     * @return mixed
     */
    protected function resolve($concrete, array $parameters = [])
    {
        if ($concrete instanceof Closure) {
            return $concrete($this, $parameters);
        }
        if (!is_string($concrete) || !class_exists($concrete)) {
            $display = is_scalar($concrete) ? (string) $concrete : gettype($concrete);
            throw new ContainerException("Target [{$display}] is not resolvable.");
        }
        return $this->build($concrete, $parameters);
    }

    /**
     * @param string $class
     * @param array<string, mixed> $parameters
     * @return object
     */
    protected function build($class, array $parameters = [])
    {
        $reflector = new ReflectionClass($class);
        if (!$reflector->isInstantiable()) {
            throw new ContainerException("Target [{$class}] is not instantiable.");
        }
        $constructor = $reflector->getConstructor();
        if ($constructor === null) {
            return new $class();
        }
        return $reflector->newInstanceArgs($this->resolveDependencies($constructor->getParameters(), $parameters));
    }

    /**
     * Call a callback, injecting class-hinted dependencies and named primitives.
     *
     * @param callable|array|string $callback Closure, [class|object, method], "Class@method", or function name.
     * @param array<string, mixed> $parameters
     * @return mixed
     */
    public function call($callback, array $parameters = [])
    {
        if (is_array($callback)) {
            $target = is_string($callback[0]) ? $this->make($callback[0]) : $callback[0];
            $reflector = new ReflectionMethod($target, $callback[1]);
        } elseif ($callback instanceof Closure) {
            $target = null;
            $reflector = new ReflectionFunction($callback);
        } elseif (is_string($callback) && strpos($callback, '@') !== false) {
            list($class, $method) = explode('@', $callback, 2);
            $target = $this->make($class);
            $reflector = new ReflectionMethod($target, $method);
        } elseif (is_string($callback) && is_callable($callback)) {
            $target = null;
            $reflector = new ReflectionFunction($callback);
        } else {
            throw new ContainerException('Invalid callback given to Container::call().');
        }
        $args = $this->resolveDependencies($reflector->getParameters(), $parameters);
        if ($target === null) {
            return $reflector->invokeArgs($args);
        }
        return $reflector->invokeArgs($target, $args);
    }

    /**
     * @param array<int, ReflectionParameter> $parameters
     * @param array<string, mixed> $primitives
     * @return array<int, mixed>
     */
    protected function resolveDependencies(array $parameters, array $primitives)
    {
        $args = [];
        foreach ($parameters as $param) {
            $name = $param->getName();
            $type = $param->getType();
            $class = $type instanceof ReflectionNamedType && !$type->isBuiltin() ? $type->getName() : null;
            if (array_key_exists($name, $primitives)) {
                $value = $primitives[$name];
                if ($class === null || $value instanceof $class) {
                    $args[] = $value;
                    continue;
                }
            }
            if ($class !== null) {
                $dependency = $this->make($class);
                if ($dependency instanceof FormRequest) {
                    $dependency->validateResolved();
                }
                $args[] = $dependency;
                continue;
            }
            if ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
                continue;
            }
            if ($type !== null && $param->allowsNull()) {
                $args[] = null;
                continue;
            }
            $class = $param->getDeclaringClass();
            $where = $class !== null ? ' in class ' . $class->getName() : '';
            throw new ContainerException("Unresolvable dependency [\${$name}]{$where}.");
        }
        return $args;
    }

    /**
     * @param string $abstract
     * @return string
     */
    protected function normalize($abstract)
    {
        $guard = 0;
        while (isset($this->aliases[$abstract]) && $guard++ < 100) {
            $abstract = $this->aliases[$abstract];
        }
        return $abstract;
    }

    /**
     * @param \Kite\Container\Container|null $container
     * @return void
     */
    public static function setInstance(?Container $container = null)
    {
        static::$instance = $container;
    }

    /**
     * @return static|null
     */
    public static function getInstance()
    {
        return static::$instance;
    }

    /**
     * @param string $key
     * @return bool
     */
    public function offsetExists($key)
    {
        return $this->bound($key);
    }

    /**
     * @param string $key
     * @return mixed
     */
    public function offsetGet($key)
    {
        return $this->make($key);
    }

    /**
     * @param string $key
     * @param mixed $value
     */
    public function offsetSet($key, $value)
    {
        if (is_object($value) && !$value instanceof Closure) {
            $this->instance($key, $value);
        } else {
            $this->bind($key, $value);
        }
    }

    /**
     * @param string $key
     */
    public function offsetUnset($key)
    {
        $key = $this->normalize($key);
        unset($this->bindings[$key], $this->instances[$key]);
    }
}
