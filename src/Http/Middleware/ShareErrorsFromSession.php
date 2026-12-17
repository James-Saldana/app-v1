<?php

namespace Kite\Http\Middleware;

use Kite\Application;
use Kite\Http\Middleware;
use Kite\Http\Request;
use Kite\Support\MessageBag;

class ShareErrorsFromSession implements Middleware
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
        $errors = new MessageBag();
        $session = $request->session();
        if ($session !== null) {
            $errors = new MessageBag((array) $session->get('errors', []));
        }
        if ($this->app->bound('view')) {
            $this->app->make('view')->share('errors', $errors);
        }
        return $next($request);
    }
}
