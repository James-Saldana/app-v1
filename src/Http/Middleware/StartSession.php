<?php

namespace Kite\Http\Middleware;

use Kite\Application;
use Kite\Http\Middleware;
use Kite\Http\Request;
use Throwable;

class StartSession implements Middleware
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
     * @return mixed
     */
    public function handle(Request $request, callable $next)
    {
        $session = $this->app->make('session');
        $session->start();
        $request->setSession($session);
        $session->setPreviousUrl($request->fullUrl());
        try {
            $response = $next($request);
        } catch (Throwable $e) {
            $session->save();
            throw $e;
        }
        $session->save();
        return $response;
    }
}
