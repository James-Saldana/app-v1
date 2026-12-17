<?php

namespace Kite\Http;

use Kite\Container\Container;

class Pipeline
{
    /**
     * @var \Kite\Container\Container
     */
    protected $container;

    /**
     * @var mixed
     */
    protected $passable;

    /**
     * @var array<int, mixed>
     */
    protected $pipes = [];

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * @param mixed $passable
     * @return $this
     */
    public function send($passable)
    {
        $this->passable = $passable;
        return $this;
    }

    /**
     * @param array<int, mixed> $pipes
     * @return $this
     */
    public function through(array $pipes)
    {
        $this->pipes = $pipes;
        return $this;
    }

    /**
     * @param callable $destination
     * @return mixed
     */
    public function then(callable $destination)
    {
        $pipeline = array_reduce(
            array_reverse($this->pipes),
            $this->carry(),
            function ($passable) use ($destination) {
                return $destination($passable);
            }
        );
        return $pipeline($this->passable);
    }

    /**
     * @return callable
     */
    protected function carry()
    {
        return function ($stack, $pipe) {
            return function ($passable) use ($stack, $pipe) {
                $callable = $this->preparePipe($pipe);
                return $callable($passable, $stack);
            };
        };
    }

    /**
     * @param mixed $pipe
     * @return callable
     */
    protected function preparePipe($pipe)
    {
        if (is_string($pipe)) {
            $middleware = $this->container->make($pipe);
            return function ($passable, $next) use ($middleware) {
                return $middleware->handle($passable, $next);
            };
        }
        if (is_callable($pipe)) {
            return $pipe;
        }
        if (is_object($pipe) && method_exists($pipe, 'handle')) {
            return function ($passable, $next) use ($pipe) {
                return $pipe->handle($passable, $next);
            };
        }
        throw new \InvalidArgumentException('A pipeline pipe must be a callable or a middleware object.');
    }
}
