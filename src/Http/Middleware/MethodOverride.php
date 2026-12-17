<?php

namespace Kite\Http\Middleware;

use Kite\Http\Middleware;
use Kite\Http\Request;

class MethodOverride implements Middleware
{
    /**
     * @var array<int, string>
     */
    protected $allowed = ['PUT', 'PATCH', 'DELETE', 'OPTIONS'];

    /**
     * @param Request $request
     * @param callable $next
     * @return mixed
     */
    public function handle(Request $request, callable $next)
    {
        if ($request->isMethod('POST')) {
            $method = $request->input('_method');
            if (!is_string($method) || $method === '') {
                $method = $request->header('x-http-method-override');
            }
            if (is_string($method)) {
                $method = strtoupper(trim($method));
                if (in_array($method, $this->allowed, true)) {
                    $request->setMethod($method);
                }
            }
        }
        return $next($request);
    }
}
