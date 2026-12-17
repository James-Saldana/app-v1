<?php

namespace Kite\Routing;

use Kite\Application;
use Kite\Http\RedirectResponse;

class Redirector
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
     * @param string $path
     * @param int $status
     * @param array<string, string> $headers
     * @return \Kite\Http\RedirectResponse
     */
    public function to($path, $status = 302, array $headers = [])
    {
        return new RedirectResponse($path, $status, $headers, $this->app);
    }

    /**
     * @param string $path
     * @return \Kite\Http\RedirectResponse
     */
    public function away($path)
    {
        return $this->to($path);
    }

    /**
     * @param int $status
     * @return \Kite\Http\RedirectResponse
     */
    public function back($status = 302)
    {
        $url = $this->app->make('session')->previousUrl();
        return $this->to($url !== '' ? $url : '/', $status);
    }

    /**
     * @param int $status
     * @return \Kite\Http\RedirectResponse
     */
    public function home($status = 302)
    {
        return $this->to('/', $status);
    }

    /**
     * @param string $name
     * @param array<string, mixed> $parameters
     * @param int $status
     * @return \Kite\Http\RedirectResponse
     */
    public function route($name, array $parameters = [], $status = 302)
    {
        return $this->to($this->app->make('router')->url($name, $parameters), $status);
    }
}
