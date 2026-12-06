<?php

namespace Kite\Exceptions;

use Kite\Http\Request;
use Kite\Http\Response;
use Throwable;

class ExceptionHandler
{
    /**
     * @var bool
     */
    protected $debug;

    /**
     * @var array<int, callable>
     */
    protected $reporters = [];

    /**
     * @param bool $debug
     */
    public function __construct($debug = false)
    {
        $this->debug = (bool) $debug;
    }

    /**
     * @param callable $reporter Receives the Throwable.
     */
    public function reportUsing(callable $reporter)
    {
        $this->reporters[] = $reporter;
    }

    /**
     * @param Throwable $e
     */
    public function report(Throwable $e)
    {
        foreach ($this->reporters as $reporter) {
            $reporter($e);
        }
        if (PHP_SAPI === 'cli') {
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
        if ($e instanceof HttpException) {
            $status = $e->getStatusCode();
            $fallback = isset(Response::$statusTexts[$status]) ? Response::$statusTexts[$status] : 'Error';
            $message = $e->getMessage() !== '' ? $e->getMessage() : $fallback;
            return new Response($message, $status, $e->getHeaders());
        }
        $status = 500;
        if ($this->debug) {
            $body = get_class($e) . ': ' . $e->getMessage()
                . ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL
                . $e->getTraceAsString();
        } else {
            $body = 'Internal Server Error';
        }
        return new Response($body, $status);
    }
}
