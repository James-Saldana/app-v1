<?php

namespace Kite\Http;

class Response
{
    /**
     * @var array<int, string>
     */
    public static $statusTexts = [
        100 => 'Continue',
        101 => 'Switching Protocols',
        200 => 'OK',
        201 => 'Created',
        202 => 'Accepted',
        204 => 'No Content',
        301 => 'Moved Permanently',
        302 => 'Found',
        304 => 'Not Modified',
        307 => 'Temporary Redirect',
        308 => 'Permanent Redirect',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        409 => 'Conflict',
        419 => 'Page Expired',
        422 => 'Unprocessable Entity',
        429 => 'Too Many Requests',
        500 => 'Internal Server Error',
        501 => 'Not Implemented',
        503 => 'Service Unavailable',
    ];

    /**
     * @var string
     */
    protected $content;

    /**
     * @var int
     */
    protected $status;

    /**
     * @var array<string, string>
     */
    protected $headers = [];

    /**
     * @param string $content
     * @param int $status
     * @param array<string, string> $headers
     */
    public function __construct($content = '', $status = 200, array $headers = [])
    {
        $this->content = (string) $content;
        $this->setStatusCode($status);
        foreach ($headers as $name => $value) {
            $this->headers[$name] = $value;
        }
    }

    /**
     * @param string $content
     * @param int $status
     * @param array<string, string> $headers
     * @return static
     */
    public static function make($content = '', $status = 200, array $headers = [])
    {
        return new static($content, $status, $headers);
    }

    /**
     * @param mixed $data
     * @param int $status
     * @param array<string, string> $headers
     * @param int $options
     * @return static
     */
    public static function json($data, $status = 200, array $headers = [], $options = 0)
    {
        $headers = array_merge(['Content-Type' => 'application/json'], $headers);
        return new static(json_encode($data, $options), $status, $headers);
    }

    /**
     * @param int $code
     * @return $this
     */
    public function setStatusCode($code)
    {
        $this->status = (int) $code;
        return $this;
    }

    /**
     * @return int
     */
    public function getStatusCode()
    {
        return $this->status;
    }

    /**
     * @return string
     */
    public function statusText()
    {
        return isset(self::$statusTexts[$this->status]) ? self::$statusTexts[$this->status] : '';
    }

    /**
     * @param string $name
     * @param string $value
     * @return $this
     */
    public function withHeader($name, $value)
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders()
    {
        return $this->headers;
    }

    /**
     * @param string $content
     * @return $this
     */
    public function setContent($content)
    {
        $this->content = (string) $content;
        return $this;
    }

    /**
     * @return string
     */
    public function getContent()
    {
        return $this->content;
    }

    /**
     * @return $this
     */
    public function send()
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value, true, $this->status);
            }
        }
        echo $this->content;
        return $this;
    }
}
