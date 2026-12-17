<?php

namespace Kite\Exceptions;

use Throwable;

class ThrottleRequestsException extends HttpException
{
    /**
     * @param string $message
     * @param array<string, string> $headers
     * @param int $code
     * @param Throwable|null $previous
     */
    public function __construct($message = 'Too Many Requests.', array $headers = [], $code = 0, ?Throwable $previous = null)
    {
        parent::__construct(429, $message, $headers, $code, $previous);
    }
}
