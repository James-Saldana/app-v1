<?php

namespace Kite\Http;

use Kite\Session\Store;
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
     * @var \Kite\Session\Store|null
     */
    protected $session;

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
        $uri = isset($_SERVER['REQUEST_URI']) ? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '/';
        $body = $_POST;
        $contentType = isset($headers['content-type']) ? $headers['content-type'] : '';
        if (strpos(strtolower((string) $contentType), 'json') !== false) {
            $decoded = json_decode((string) file_get_contents('php://input'), true);
            if (is_array($decoded)) {
                $body = $decoded;
            }
        }
        return new static(
            $method,
            $uri === null || $uri === false ? '/' : $uri,
            $_GET,
            $body,
            $headers,
            $_COOKIE,
            $_SERVER
        );
    }

    /**
     * @return string
     */
    public function method()
    {
        return $this->method;
    }

    /**
     * @param string $method
     * @return $this
     */
    public function setMethod($method)
    {
        $this->method = strtoupper($method);
        return $this;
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
     * @param string $key
     * @return bool
     */
    public function has($key)
    {
        return Arr::has($this->all(), $key);
    }

    /**
     * @param string $key
     * @return bool
     */
    public function filled($key)
    {
        $value = $this->input($key);
        if ($value === null) {
            return false;
        }
        if (is_string($value)) {
            return trim($value) !== '';
        }
        if (is_array($value)) {
            return count($value) > 0;
        }
        return true;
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
     * @param string $value
     * @return $this
     */
    public function setHeader($name, $value)
    {
        $this->headers[strtolower($name)] = $value;
        return $this;
    }

    /**
     * @param string $name
     * @return bool
     */
    public function hasHeader($name)
    {
        return isset($this->headers[strtolower($name)]);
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
     * @return \Kite\Session\Store|null
     */
    public function session()
    {
        return $this->session;
    }

    /**
     * @param \Kite\Session\Store $session
     * @return $this
     */
    public function setSession(Store $session)
    {
        $this->session = $session;
        return $this;
    }

    /**
     * @return bool
     */
    public function hasSession()
    {
        return $this->session !== null;
    }

    /**
     * @return bool
     */
    public function isJson()
    {
        $contentType = (string) $this->header('content-type', '');
        return strpos(strtolower($contentType), 'json') !== false;
    }

    /**
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function json($key = null, $default = null)
    {
        if ($key === null) {
            return $this->body;
        }
        return Arr::get($this->body, $key, $default);
    }

    /**
     * @return bool
     */
    public function wantsJson()
    {
        $acceptable = (string) $this->header('accept', '');
        return strpos($acceptable, '/json') !== false || strpos($acceptable, '+json') !== false;
    }

    /**
     * @return bool
     */
    public function expectsJson()
    {
        return ($this->isAjax() && !$this->pjax()) || $this->wantsJson();
    }

    /**
     * @return bool
     */
    public function pjax()
    {
        return $this->hasHeader('x-pjax');
    }

    /**
     * @return string|null
     */
    public function bearerToken()
    {
        $header = $this->header('authorization');
        if (is_string($header) && strpos($header, ' ') !== false) {
            list($scheme, $token) = explode(' ', $header, 2);
            if (strcasecmp($scheme, 'Bearer') === 0) {
                $token = trim($token);
                return $token !== '' ? $token : null;
            }
        }
        $token = $this->header('x-api-token');
        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * @return string
     */
    public function scheme()
    {
        $https = $this->server('HTTPS');
        if (!empty($https) && $https !== 'off') {
            return 'https';
        }
        return 'http';
    }

    /**
     * @return string
     */
    public function root()
    {
        $host = $this->header('host');
        if (!is_string($host) || $host === '') {
            $host = $this->server('HTTP_HOST', 'localhost');
        }
        return $this->scheme() . '://' . $host;
    }

    /**
     * @return string
     */
    public function url()
    {
        return rtrim($this->root(), '/') . $this->path();
    }

    /**
     * @return string
     */
    public function fullUrl()
    {
        $query = $this->server('QUERY_STRING');
        if (is_string($query) && $query !== '') {
            return $this->url() . '?' . $query;
        }
        return $this->url();
    }

    /**
     * @return bool
     */
    public function isSecure()
    {
        return $this->scheme() === 'https';
    }

    /**
     * @return string|null
     */
    public function ip()
    {
        return $this->server('REMOTE_ADDR');
    }

    /**
     * @param array<string, string|array<int, string>> $rules
     * @param array<string, string> $messages
     * @param array<string, string> $attributes
     * @return array<string, mixed>
     */
    public function validate(array $rules, array $messages = [], array $attributes = [])
    {
        return container('validator')->make($this->all(), $rules, $messages, $attributes)->validate();
    }
}
