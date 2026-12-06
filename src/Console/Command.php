<?php

namespace Kite\Console;

use Kite\Container\Container;
use RuntimeException;

abstract class Command
{
    /**
     * @var \Kite\Container\Container|null
     */
    protected $app;

    /**
     * e.g. "greet {name=World : Who to greet} {--shout : Shout it}"
     *
     * @var string
     */
    protected $signature = '';

    /**
     * @var string
     */
    protected $description = '';

    /**
     * @var Output|null
     */
    protected $output;

    /**
     * @var array<string, mixed>
     */
    protected $arguments = [];

    /**
     * @var array<string, mixed>
     */
    protected $options = [];

    /**
     * @var array<int, array{name: string, required: bool, default: mixed}>
     */
    protected $argumentSpec = [];

    /**
     * @var array<string, mixed>
     */
    protected $optionDefaults = [];

    public function __construct()
    {
        $this->parseSignature();
    }

    /**
     * @return string
     */
    public function getName()
    {
        if (preg_match('/^\s*(\S+)/', $this->signature, $m)) {
            return $m[1];
        }
        return '';
    }

    /**
     * @return string
     */
    public function getDescription()
    {
        return $this->description;
    }

    /**
     * @return string
     */
    public function getSignature()
    {
        return $this->signature;
    }

    /**
     * @param Output $output
     * @return $this
     */
    public function setOutput(Output $output)
    {
        $this->output = $output;
        return $this;
    }

    /**
     * @param \Kite\Container\Container $app
     * @return $this
     */
    public function setApplication(Container $app)
    {
        $this->app = $app;
        return $this;
    }

    /**
     * @param array<int, string> $tokens
     * @param Output $output
     * @return int
     */
    public function run(array $tokens, Output $output)
    {
        $this->output = $output;
        list($this->arguments, $this->options) = $this->parseTokens($tokens);
        return (int) $this->handle();
    }

    /**
     * @return int
     */
    abstract public function handle();

    protected function parseSignature()
    {
        if (!preg_match_all('/\{([^}]+)\}/', $this->signature, $matches)) {
            return;
        }
        foreach ($matches[1] as $token) {
            $token = trim($token);
            if (strpos($token, ' : ') !== false) {
                list($token) = explode(' : ', $token, 2);
                $token = trim($token);
            }
            if (strpos($token, '--') === 0) {
                $token = substr($token, 2);
                if (strpos($token, '=') !== false) {
                    list($name, $default) = explode('=', $token, 2);
                } else {
                    $name = $token;
                    $default = false;
                }
                $this->optionDefaults[$name] = $default;
                continue;
            }
            $required = true;
            $default = null;
            if (substr($token, -1) === '?') {
                $required = false;
                $token = substr($token, 0, -1);
            }
            if (strpos($token, '=') !== false) {
                list($name, $default) = explode('=', $token, 2);
                $required = false;
            } else {
                $name = $token;
            }
            $this->argumentSpec[] = ['name' => $name, 'required' => $required, 'default' => $default];
        }
    }

    /**
     * @param array<int, string> $tokens
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    protected function parseTokens(array $tokens)
    {
        $positional = [];
        $options = [];
        foreach ($tokens as $token) {
            if (strpos($token, '--') === 0) {
                $token = substr($token, 2);
                if (strpos($token, '=') !== false) {
                    list($name, $value) = explode('=', $token, 2);
                } else {
                    $name = $token;
                    $value = true;
                }
                $options[$name] = $value;
            } else {
                $positional[] = $token;
            }
        }
        $arguments = [];
        $i = 0;
        foreach ($this->argumentSpec as $spec) {
            if (array_key_exists($i, $positional)) {
                $arguments[$spec['name']] = $positional[$i];
                $i++;
            } elseif ($spec['required']) {
                throw new RuntimeException("Missing required argument [{$spec['name']}] for command [{$this->getName()}].");
            } else {
                $arguments[$spec['name']] = $spec['default'];
            }
        }
        foreach ($this->optionDefaults as $name => $default) {
            if (!array_key_exists($name, $options)) {
                $options[$name] = $default;
            }
        }
        return [$arguments, $options];
    }

    /**
     * @param string|null $name
     * @param mixed $default
     * @return mixed
     */
    protected function argument($name = null, $default = null)
    {
        if ($name === null) {
            return $this->arguments;
        }
        return array_key_exists($name, $this->arguments) ? $this->arguments[$name] : $default;
    }

    /**
     * @param string|null $name
     * @param mixed $default
     * @return mixed
     */
    protected function option($name = null, $default = null)
    {
        if ($name === null) {
            return $this->options;
        }
        return array_key_exists($name, $this->options) ? $this->options[$name] : $default;
    }

    /**
     * @param string $message
     */
    protected function line($message = '')
    {
        $this->output->line($message);
    }

    /**
     * @param string $message
     */
    protected function info($message)
    {
        $this->output->info($message);
    }

    /**
     * @param string $message
     */
    protected function warn($message)
    {
        $this->output->warn($message);
    }

    /**
     * @param string $message
     */
    protected function error($message)
    {
        $this->output->error($message);
    }
}
