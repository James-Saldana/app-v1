<?php

namespace Kite\Http\Middleware;

use Kite\Http\Middleware;
use Kite\Http\Request;

class ForceJsonResponse implements Middleware
{
    /**
     * @param Request $request
     * @param callable $next
     * @return mixed
     */
    public function handle(Request $request, callable $next)
    {
        $request->setHeader('accept', 'application/json');
        return $next($request);
    }
}
