<?php

namespace Kite\Http;

use Kite\Support\Arr;

class Request
{
    /**
     * @var string
     */
    protected $method;

    /**
     * @var string
     */
    protected $uri;

    /**
     * @var array<string, mixed>
     */
    protected $query;

    /**
     * @var array<string, mixed>
     */
    protected $body;

    /**
     * @var array<string, string>
     */
    protected $headers;

    /**
     * @var array<string, mixed>
     */
    protected $cookies;

    /**
     * @var array<string, mixed>
     */
    protected $server;

    /**
     * @param string $method
     * @param string $uri
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     * @param array<string, mixed> $cookies
     * @param array<string, mixed> $server
     */
    public function __construct(
        $method = 'GET',
        $uri = '/',
        array $query = [],
        array $body = [],
        array $headers = [],
        array $cookies = [],
        array $server = []
    ) {
        $this->method = strtoupper($method);
        $this->uri = '/' . trim($uri, '/');
        $this->query = $query;
        $this->body = $body;
        $this->cookies = $cookies;
        $this->server = $server;
        $this->headers = [];
        foreach ($headers as $name => $value) {
            $this->headers[strtolower($name)] = $value;
        }
    }

    /**
     * @return static
     */
    public static function capture()
    {
        $headers = [];
        if (function_exists('getallheaders')) {
            foreach ((array) getallheaders() as $name => $value) {
                $headers[strtolower($name)] = $value;
            }
        } else {
            foreach ($_SERVER as $key => $value) {
                if (strpos($key, 'HTTP_') === 0) {
                    $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = $value;
                }
            }
        }
        $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
        if (isset($_POST['_method'])) {
            $method = $_POST['_method'];
        } elseif (isset($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
            $method = $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'];
        }
        $uri = isset($_SERVER['REQUEST_URI']) ? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '/';
        return new static($method, $uri === null || $uri === false ? '/' : $uri, $_GET, $_POST, $headers, $_COOKIE, $_SERVER);
    }

    /**
     * @return string
     */
    public function method()
    {
        return $this->method;
    }

    /**
     * @return string
     */
    public function path()
    {
        return $this->uri;
    }

    /**
     * @return string
     */
    public function uri()
    {
        return $this->path();
    }

    /**
     * @param string $method
     * @return bool
     */
    public function isMethod($method)
    {
        return strtoupper($method) === $this->method;
    }

    /**
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function query($key = null, $default = null)
    {
        if ($key === null) {
            return $this->query;
        }
        return Arr::get($this->query, $key, $default);
    }

    /**
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function post($key = null, $default = null)
    {
        if ($key === null) {
            return $this->body;
        }
        return Arr::get($this->body, $key, $default);
    }

    /**
     * Query parameters merged with body parameters.
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function input($key = null, $default = null)
    {
        $all = array_merge($this->query, $this->body);
        if ($key === null) {
            return $all;
        }
        return Arr::get($all, $key, $default);
    }

    /**
     * @return array<string, mixed>
     */
    public function all()
    {
        return array_merge($this->query, $this->body);
    }

    /**
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    public function header($name, $default = null)
    {
        $name = strtolower($name);
        return isset($this->headers[$name]) ? $this->headers[$name] : $default;
    }

    /**
     * @return array<string, string>
     */
    public function headers()
    {
        return $this->headers;
    }

    /**
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    public function cookie($name, $default = null)
    {
        return array_key_exists($name, $this->cookies) ? $this->cookies[$name] : $default;
    }

    /**
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function server($key = null, $default = null)
    {
        if ($key === null) {
            return $this->server;
        }
        return array_key_exists($key, $this->server) ? $this->server[$key] : $default;
    }

    /**
     * @return bool
     */
    public function isAjax()
    {
        return $this->header('x-requested-with') === 'XMLHttpRequest';
    }

    /**
     * @return string|null
     */
    public function ip()
    {
        return $this->server('REMOTE_ADDR');
    }
}
