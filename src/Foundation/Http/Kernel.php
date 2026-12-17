<?php

namespace Kite\Foundation\Http;

use Kite\Application;
use Kite\Exceptions\AuthenticationException;
use Kite\Exceptions\HttpException;
use Kite\Http\Middleware\Authenticate;
use Kite\Http\Middleware\ForceJsonResponse;
use Kite\Http\Middleware\MethodOverride;
use Kite\Http\Middleware\ShareErrorsFromSession;
use Kite\Http\Middleware\StartSession;
use Kite\Http\Middleware\ThrottleRequests;
use Kite\Http\Middleware\VerifyCsrfToken;
use Kite\Http\MiddlewareResolver;
use Kite\Http\Pipeline;
use Kite\Http\Request;
use Kite\Http\Response;
use Kite\Validation\ValidationException;
use Throwable;

class Kernel
{
    /**
     * @var \Kite\Application
     */
    protected $app;

    /**
     * @var \Kite\Http\Router
     */
    protected $router;

    /**
     * @var \Kite\Http\MiddlewareResolver
     */
    protected $middlewareResolver;

    /**
     * @var array<int, string>
     */
    protected $middleware = [
        MethodOverride::class,
    ];

    /**
     * @var array<string, array<int, string>>
     */
    protected $middlewareGroups = [
        'web' => [
            StartSession::class,
            ShareErrorsFromSession::class,
            VerifyCsrfToken::class,
        ],
        'api' => [
            ForceJsonResponse::class,
        ],
    ];

    /**
     * @var array<string, string>
     */
    protected $middlewareAliases = [
        'auth' => Authenticate::class,
        'csrf' => VerifyCsrfToken::class,
        'errors' => ShareErrorsFromSession::class,
        'json' => ForceJsonResponse::class,
        'method' => MethodOverride::class,
        'session' => StartSession::class,
        'throttle' => ThrottleRequests::class,
    ];

    public function __construct(Application $app)
    {
        $this->app = $app;
        $this->router = $app->make('router');
        $this->router->throwHttpExceptions(true);
        $this->middlewareResolver = new MiddlewareResolver($app);
        $this->middlewareResolver->groups($this->middlewareGroups);
        $this->middlewareResolver->aliases($this->middlewareAliases);
        $this->router->setMiddlewareResolver($this->middlewareResolver);
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function handle(Request $request)
    {
        try {
            $response = $this->sendRequestThroughRouter($request);
        } catch (Throwable $e) {
            $this->reportException($e);
            $response = $this->renderException($request, $e);
        }
        return $response;
    }

    /**
     * @param Request $request
     * @return Response
     */
    protected function sendRequestThroughRouter(Request $request)
    {
        return $this->sendThroughPipeline($request, $this->middleware, function (Request $request) {
            return $this->router->dispatch($request);
        });
    }

    /**
     * @param Request $request
     * @param array<int, string> $middleware
     * @param callable $destination
     * @return Response
     */
    protected function sendThroughPipeline(Request $request, array $middleware, callable $destination)
    {
        $pipes = $this->middlewareResolver->resolve($middleware);
        return (new Pipeline($this->app))->send($request)->through($pipes)->then($destination);
    }

    /**
     * @param Throwable $e
     * @return void
     */
    protected function reportException(Throwable $e)
    {
        if ($e instanceof HttpException || $e instanceof ValidationException || $e instanceof AuthenticationException) {
            return;
        }
        $this->app->make('exception.handler')->report($e);
    }

    /**
     * @param Request $request
     * @param Throwable $e
     * @return Response
     */
    protected function renderException(Request $request, Throwable $e)
    {
        return $this->app->make('exception.handler')->render($request, $e);
    }

    /**
     * @param Request $request
     * @param Response $response
     * @return void
     */
    public function terminate(Request $request, Response $response)
    {
    }

    /**
     * @return \Kite\Http\MiddlewareResolver
     */
    public function middlewareResolver()
    {
        return $this->middlewareResolver;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function getMiddlewareGroups()
    {
        return $this->middlewareGroups;
    }

    /**
     * @return array<string, string>
     */
    public function getMiddlewareAliases()
    {
        return $this->middlewareAliases;
    }
}
