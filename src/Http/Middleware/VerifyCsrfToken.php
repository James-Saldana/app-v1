<?php

namespace Kite\Http\Middleware;

use Kite\Application;
use Kite\Exceptions\HttpException;
use Kite\Http\Middleware;
use Kite\Http\Request;
use Kite\Support\Str;

class VerifyCsrfToken implements Middleware
{
    /**
     * @var \Kite\Application
     */
    protected $app;

    /**
     * @var array<int, string>
     */
    protected $except = [];

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * @param Request $request
     * @param callable $next
     * @return mixed
     */
    public function handle(Request $request, callable $next)
    {
        if ($this->isReading($request) || $this->inExceptArray($request) || $this->tokensMatch($request)) {
            return $next($request);
        }
        throw new HttpException(419, 'Page expired. Please refresh the page and try again.');
    }

    /**
     * @param Request $request
     * @return bool
     */
    protected function isReading(Request $request)
    {
        return in_array($request->method(), ['HEAD', 'GET', 'OPTIONS'], true);
    }

    /**
     * @param Request $request
     * @return bool
     */
    protected function inExceptArray(Request $request)
    {
        $path = $request->path();
        $relative = ltrim($path, '/');
        foreach ($this->except() as $except) {
            if ($except === $path || $except === $relative) {
                return true;
            }
            if (Str::is($except, $path) || Str::is($except, $relative)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array<int, string>
     */
    protected function except()
    {
        $configured = (array) container('config')->get('http.csrf.except', []);
        return array_values(array_merge($this->except, $configured));
    }

    /**
     * @param Request $request
     * @return bool
     */
    protected function tokensMatch(Request $request)
    {
        $session = $request->session();
        if ($session === null) {
            return false;
        }
        $token = $this->getTokenFromRequest($request);
        $sessionToken = $session->token();
        if (!is_string($token) || !is_string($sessionToken) || $token === '') {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }

    /**
     * @param Request $request
     * @return string|null
     */
    protected function getTokenFromRequest(Request $request)
    {
        $token = $request->input('_token');
        if (is_string($token) && $token !== '') {
            return $token;
        }
        foreach (['x-csrf-token', 'x-xsrf-token'] as $header) {
            $value = $request->header($header);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }
        return null;
    }
}
