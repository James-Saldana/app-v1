<?php

namespace Kite\Exceptions;

use RuntimeException;
use Throwable;

class HttpException extends RuntimeException
{
    /**
     * @var int
     */
    protected $statusCode;

    /**
     * @var array<string, string>
     */
    protected $headers;

    /**
     * @param int $statusCode
     * @param string $message
     * @param array<string, string> $headers
     * @param int $code
     * @param Throwable|null $previous
     */
    public function __construct($statusCode, $message = '', array $headers = [], $code = 0, Throwable $previous = null)
    {
        $this->statusCode = (int) $statusCode;
        $this->headers = $headers;
        parent::__construct($message, $code, $previous);
    }

    /**
     * @return int
     */
    public function getStatusCode()
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders()
    {
        return $this->headers;
    }
}
