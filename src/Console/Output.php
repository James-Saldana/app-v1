<?php

namespace Kite\Console;

class Output
{
    /**
     * @var resource
     */
    protected $stream;

    /**
     * @param resource|null $stream
     */
    public function __construct($stream = null)
    {
        $this->stream = $stream !== null ? $stream : STDOUT;
    }

    /**
     * @param string $message
     */
    public function write($message)
    {
        fwrite($this->stream, $message);
    }

    /**
     * @param string $message
     */
    public function line($message = '')
    {
        $this->write($message . PHP_EOL);
    }

    /**
     * @param string $message
     */
    public function info($message)
    {
        $this->line($message);
    }

    /**
     * @param string $message
     */
    public function warn($message)
    {
        $this->line('WARNING: ' . $message);
    }

    /**
     * @param string $message
     */
    public function error($message)
    {
        $this->line('ERROR: ' . $message);
    }
}
