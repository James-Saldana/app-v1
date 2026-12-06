<?php

namespace Kite\Http;

class Route
{
    /**
     * @var array<int, string>
     */
    public $methods;

    /**
     * @var string
     */
    public $uri;

    /**
     * @var mixed
     */
    public $action;

    /**
     * @var array<int, string>
     */
    public $middleware = [];

    /**
     * @var string|null
     */
    public $name;

    /**
     * @var array<string, string>
     */
    protected $wheres = [];

    /**
     * @param array<int, string> $methods
     * @param string $uri
     * @param mixed $action
     */
    public function __construct(array $methods, $uri, $action)
    {
        $this->methods = array_map('strtoupper', $methods);
        $this->uri = $uri;
        $this->action = $action;
    }

    /**
     * @param string $name
     * @return $this
     */
    public function name($name)
    {
        $this->name = $name;
        return $this;
    }

    /**
     * @param string|array<int, string> $middleware
     * @return $this
     */
    public function middleware($middleware)
    {
        foreach ((array) $middleware as $item) {
            $this->middleware[] = $item;
        }
        return $this;
    }

    /**
     * @param string $name
     * @param string $pattern
     * @return $this
     */
    public function where($name, $pattern)
    {
        $this->wheres[$name] = $pattern;
        return $this;
    }

    /**
     * @return string
     */
    public function compile()
    {
        $wheres = $this->wheres;
        $uri = preg_replace_callback('#/\{(\w+)\?\}#', function ($m) {
            return '(?:/(?P<' . $m[1] . '>[^/]+))?';
        }, $this->uri);
        $uri = preg_replace_callback('#\{(\w+)\}#', function ($m) use ($wheres) {
            $name = $m[1];
            $pattern = isset($wheres[$name]) ? $wheres[$name] : '[^/]+';
            return '(?P<' . $name . '>' . $pattern . ')';
        }, $uri);
        return '#^' . $uri . '$#';
    }

    /**
     * @param string $path
     * @param array<string, string>|null $parameters
     * @return bool
     */
    public function matchesPath($path, &$parameters = null)
    {
        $parameters = [];
        if (!preg_match($this->compile(), $path, $matches)) {
            return false;
        }
        foreach ($matches as $key => $value) {
            if (is_string($key) && $value !== '') {
                $parameters[$key] = $value;
            }
        }
        if (preg_match_all('#\{(\w+)\?\}#', $this->uri, $optional)) {
            foreach ($optional[1] as $name) {
                if (!array_key_exists($name, $parameters)) {
                    $parameters[$name] = null;
                }
            }
        }
        return true;
    }

    /**
     * @param string $method
     * @return bool
     */
    public function allowsMethod($method)
    {
        $method = strtoupper($method);
        if ($method === 'HEAD') {
            $method = 'GET';
        }
        return in_array($method, $this->methods, true) || in_array('ANY', $this->methods, true);
    }
}
