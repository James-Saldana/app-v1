<?php

use Kite\Container\Container;
use Kite\Exceptions\HttpException;
use Kite\Http\RedirectResponse;
use Kite\Http\Request;

if (!function_exists('container')) {
    /**
     * @param string|null $abstract
     * @param array<string, mixed> $parameters
     * @return mixed
     */
    function container($abstract = null, array $parameters = [])
    {
        $app = Container::getInstance();
        if ($app === null) {
            throw new RuntimeException('No container instance has been set.');
        }
        if ($abstract === null) {
            return $app;
        }
        return $app->make($abstract, $parameters);
    }
}

if (!function_exists('e')) {
    /**
     * @param mixed $value
     * @return string
     */
    function e($value)
    {
        if ($value === null) {
            return '';
        }
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('session')) {
    /**
     * @param string|array<string, mixed>|null $key
     * @param mixed $default
     * @return mixed
     */
    function session($key = null, $default = null)
    {
        $session = container('session');
        if ($key === null) {
            return $session;
        }
        if (is_array($key)) {
            foreach ($key as $name => $value) {
                $session->put($name, $value);
            }
            return $session;
        }
        return $session->get($key, $default);
    }
}

if (!function_exists('flash')) {
    /**
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    function flash($key = 'status', $default = null)
    {
        return container('session')->get($key, $default);
    }
}

if (!function_exists('old')) {
    /**
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    function old($key = null, $default = null)
    {
        $session = container('session');
        if ($key === null) {
            return $session->getOldInput();
        }
        return $session->getOldInput($key, $default);
    }
}

if (!function_exists('csrf_token')) {
    /**
     * @return string
     */
    function csrf_token()
    {
        $session = container('session');
        $token = $session->token();
        return is_string($token) ? $token : '';
    }
}

if (!function_exists('csrf_field')) {
    /**
     * @return string
     */
    function csrf_field()
    {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('config')) {
    /**
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    function config($key = null, $default = null)
    {
        return container('config')->get($key, $default);
    }
}

if (!function_exists('route')) {
    /**
     * @param string $name
     * @param array<string, mixed> $parameters
     * @return string
     */
    function route($name, array $parameters = [])
    {
        return container('router')->url($name, $parameters);
    }
}

if (!function_exists('redirect')) {
    /**
     * @param string|null $to
     * @return \Kite\Routing\Redirector|\Kite\Http\RedirectResponse
     */
    function redirect($to = null)
    {
        $redirector = container('redirect');
        if ($to === null) {
            return $redirector;
        }
        return $redirector->to($to);
    }
}

if (!function_exists('view')) {
    /**
     * @param string $view
     * @param array<string, mixed> $data
     * @return \Kite\View\View
     */
    function view($view, array $data = [])
    {
        return container('view')->make($view, $data);
    }
}

if (!function_exists('abort')) {
    /**
     * @param int $status
     * @param string $message
     * @param array<string, string> $headers
     * @return void
     */
    function abort($status, $message = '', array $headers = [])
    {
        throw new HttpException($status, $message, $headers);
    }
}

if (!function_exists('request')) {
    /**
     * @return \Kite\Http\Request
     */
    function request()
    {
        if (!container()->bound('request')) {
            return Request::capture();
        }
        return container('request');
    }
}
