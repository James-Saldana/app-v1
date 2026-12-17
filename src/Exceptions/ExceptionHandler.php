<?php

namespace Kite\Exceptions;

use Kite\Application;
use Kite\Container\Container;
use Kite\Http\RedirectResponse;
use Kite\Http\Request;
use Kite\Http\Response;
use Kite\Session\Store;
use Kite\Validation\ValidationException;
use Throwable;

class ExceptionHandler
{
    /**
     * @var bool
     */
    protected $debug;

    /**
     * @var \Kite\Container\Container|null
     */
    protected $app;

    /**
     * @var array<int, callable>
     */
    protected $reporters = [];

    /**
     * @var array<int, callable>
     */
    protected $renderers = [];

    /**
     * @var array<int, string>
     */
    protected static $titles = [
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        419 => 'Page Expired',
        429 => 'Too Many Requests',
        500 => 'Server Error',
        503 => 'Service Unavailable',
    ];

    /**
     * @param bool $debug
     * @param \Kite\Container\Container|null $app
     */
    public function __construct($debug = false, ?Container $app = null)
    {
        $this->debug = (bool) $debug;
        $this->app = $app;
    }

    /**
     * @param callable $reporter Receives the Throwable.
     * @return void
     */
    public function reportUsing(callable $reporter)
    {
        $this->reporters[] = $reporter;
    }

    /**
     * @param callable $renderer Receives the Request, Throwable and handler.
     * @return void
     */
    public function renderUsing(callable $renderer)
    {
        $this->renderers[] = $renderer;
    }

    /**
     * @param Throwable $e
     * @return void
     */
    public function report(Throwable $e)
    {
        foreach ($this->reporters as $reporter) {
            $reporter($e);
        }
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
            fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . PHP_EOL);
        }
    }

    /**
     * @param Request $request
     * @param Throwable $e
     * @return Response
     */
    public function render(Request $request, Throwable $e)
    {
        foreach ($this->renderers as $renderer) {
            $response = $renderer($request, $e, $this);
            if ($response instanceof Response) {
                return $response;
            }
        }
        if ($e instanceof ValidationException) {
            return $this->renderValidationException($request, $e);
        }
        if ($e instanceof AuthenticationException) {
            return $this->renderAuthenticationException($request, $e);
        }
        if ($e instanceof AuthorizationException) {
            return $this->renderHttpException($request, new HttpException(403, $e->getMessage()));
        }
        if ($e instanceof HttpException) {
            return $this->renderHttpException($request, $e);
        }
        return $this->renderServerError($request, $e);
    }

    /**
     * @param Request $request
     * @param ValidationException $e
     * @return Response
     */
    protected function renderValidationException(Request $request, ValidationException $e)
    {
        if ($e->getResponse() !== null) {
            return $e->getResponse();
        }
        if ($this->shouldReturnJson($request)) {
            return Response::json([
                'message' => $e->getMessage(),
                'errors' => $e->errors()->toArray(),
            ], $e->status());
        }
        $this->flashValidationErrors($request, $e);
        $url = $e->redirectTo();
        if ($url === null) {
            $url = $this->previousUrl($request);
        }
        return new RedirectResponse($url, 302, [], $this->app instanceof Application ? $this->app : null);
    }

    /**
     * @param Request $request
     * @param AuthenticationException $e
     * @return Response
     */
    protected function renderAuthenticationException(Request $request, AuthenticationException $e)
    {
        if ($this->shouldReturnJson($request)) {
            return Response::json(
                ['message' => $e->getMessage()],
                401,
                ['WWW-Authenticate' => 'Bearer']
            );
        }
        if ($e->redirectTo() !== null) {
            return new RedirectResponse($e->redirectTo(), 302, [], $this->app instanceof Application ? $this->app : null);
        }
        return $this->renderHttpException($request, new HttpException(401, $e->getMessage()));
    }

    /**
     * @param Request $request
     * @param HttpException $e
     * @return Response
     */
    protected function renderHttpException(Request $request, HttpException $e)
    {
        $status = $e->getStatusCode();
        $headers = $e->getHeaders();
        $message = $e->getMessage() !== '' ? $e->getMessage() : $this->title($status);
        if ($this->shouldReturnJson($request)) {
            return Response::json(['message' => $message], $status, $headers);
        }
        $body = $this->renderErrorView($status, $e, $message);
        if ($body !== null) {
            return new Response($body, $status, $headers);
        }
        return new Response($message, $status, $headers);
    }

    /**
     * @param Request $request
     * @param Throwable $e
     * @return Response
     */
    protected function renderServerError(Request $request, Throwable $e)
    {
        $message = 'Server Error';
        if ($this->shouldReturnJson($request)) {
            $payload = ['message' => $this->debug ? $e->getMessage() : $message];
            if ($this->debug) {
                $payload['exception'] = get_class($e);
                $payload['file'] = $e->getFile() . ':' . $e->getLine();
                $payload['trace'] = array_slice(explode(PHP_EOL, $e->getTraceAsString()), 0, 30);
            }
            return Response::json($payload, 500);
        }
        $body = $this->renderErrorView(500, $e, $message);
        if ($body !== null) {
            return new Response($body, 500);
        }
        $body = $message;
        if ($this->debug) {
            $body .= PHP_EOL . get_class($e) . ': ' . $e->getMessage()
                . ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL
                . $e->getTraceAsString();
        }
        return new Response($body, 500);
    }

    /**
     * @param int $status
     * @param Throwable $e
     * @param string $message
     * @return string|null
     */
    protected function renderErrorView($status, Throwable $e, $message)
    {
        if (!$this->app instanceof Container || !$this->app->bound('view')) {
            return null;
        }
        $views = $this->app->make('view');
        $data = [
            'exception' => $e,
            'status' => $status,
            'code' => $status,
            'title' => $this->title($status),
            'message' => $message,
            'debug' => $this->debug,
        ];
        foreach (['errors/' . $status, 'errors/generic'] as $candidate) {
            if ($views->exists($candidate)) {
                return $views->render($candidate, $data);
            }
        }
        return null;
    }

    /**
     * @param Request $request
     * @param ValidationException $e
     * @return void
     */
    protected function flashValidationErrors(Request $request, ValidationException $e)
    {
        $session = $request->session();
        if (!$session instanceof Store) {
            return;
        }
        $session->flash('errors', $e->errors()->toArray());
        $session->flashInput($e->validationData());
        $session->save();
    }

    /**
     * @param Request $request
     * @return string
     */
    protected function previousUrl(Request $request)
    {
        $session = $request->session();
        if ($session instanceof Store) {
            $url = $session->previousUrl();
            if ($url !== '') {
                $path = parse_url($url, PHP_URL_PATH);
                if (is_string($path) && $path !== '') {
                    $query = parse_url($url, PHP_URL_QUERY);
                    if (is_string($query) && $query !== '') {
                        return $path . '?' . $query;
                    }
                    return $path;
                }
            }
        }
        return $request->path();
    }

    /**
     * @param Request $request
     * @return bool
     */
    protected function shouldReturnJson(Request $request)
    {
        return $request->expectsJson();
    }

    /**
     * @param int $status
     * @return string
     */
    protected function title($status)
    {
        if (isset(static::$titles[$status])) {
            return static::$titles[$status];
        }
        if (isset(Response::$statusTexts[$status])) {
            return Response::$statusTexts[$status];
        }
        return 'Error';
    }
}
