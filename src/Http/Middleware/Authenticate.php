<?php

namespace Kite\Http\Middleware;

use Kite\Application;
use Kite\Exceptions\AuthenticationException;
use Kite\Http\Middleware;
use Kite\Http\Request;
use Kite\Support\Env;

class Authenticate implements Middleware
{
    /**
     * @var \Kite\Application
     */
    protected $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * @param Request $request
     * @param callable $next
     * @param string|null $guard
     * @return mixed
     */
    public function handle(Request $request, callable $next, $guard = null)
    {
        $guard = $guard === null || $guard === '' ? 'web' : (string) $guard;
        if (!$this->authenticate($request, $guard)) {
            throw new AuthenticationException('Unauthenticated.', [$guard]);
        }
        return $next($request);
    }

    /**
     * @param Request $request
     * @param string $guard
     * @return bool
     */
    protected function authenticate(Request $request, $guard)
    {
        switch ($guard) {
            case 'api':
                return $this->authenticateApi($request);
            default:
                return $this->authenticateWeb($request);
        }
    }

    /**
     * @param Request $request
     * @return bool
     */
    protected function authenticateApi(Request $request)
    {
        $token = $request->bearerToken();
        if (!is_string($token) || $token === '') {
            return false;
        }
        $expected = $this->app->make('config')->get('auth.guards.api.token');
        if (!is_string($expected) || $expected === '') {
            $expected = Env::get('API_TOKEN', '');
        }
        if (!is_string($expected) || $expected === '') {
            return false;
        }
        return hash_equals($expected, $token);
    }

    /**
     * @param Request $request
     * @return bool
     */
    protected function authenticateWeb(Request $request)
    {
        $session = $request->session();
        if ($session === null) {
            return false;
        }
        $key = (string) $this->app->make('config')->get('auth.guards.web.key', 'user_id');
        $userId = $session->get($key);
        return $userId !== null && $userId !== '';
    }
}
