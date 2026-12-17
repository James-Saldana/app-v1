<?php

namespace Kite\Http;

use Kite\Application;
use Kite\Container\Container;
use Kite\Session\Store;
use Kite\Support\MessageBag;

class RedirectResponse extends Response
{
    /**
     * @var \Kite\Application|null
     */
    protected $app;

    /**
     * @var string
     */
    protected $targetUrl;

    /**
     * @var \Kite\Session\Store|null
     */
    protected $session;

    /**
     * @param string $url
     * @param int $status
     * @param array<string, string> $headers
     * @param \Kite\Application|null $app
     */
    public function __construct($url, $status = 302, array $headers = [], ?Application $app = null)
    {
        $this->targetUrl = (string) $url;
        $this->app = $app !== null ? $app : Container::getInstance();
        parent::__construct('', $status, array_merge(['Location' => $this->targetUrl], $headers));
    }

    /**
     * @param string $url
     * @param int $status
     * @param array<string, string> $headers
     * @return static
     */
    public static function to($url, $status = 302, array $headers = [])
    {
        return new static($url, $status, $headers);
    }

    /**
     * @return string
     */
    public function getTargetUrl()
    {
        return $this->targetUrl;
    }

    /**
     * @param \Kite\Session\Store $session
     * @return $this
     */
    public function setSession(Store $session)
    {
        $this->session = $session;
        return $this;
    }

    /**
     * @return \Kite\Session\Store
     */
    public function session()
    {
        if ($this->session === null) {
            if ($this->app === null) {
                throw new \RuntimeException('No application is available to resolve the session.');
            }
            $this->session = $this->app->make('session');
        }
        return $this->session;
    }

    /**
     * @param string|array<string, mixed> $key
     * @param mixed $value
     * @return $this
     */
    public function with($key, $value = null)
    {
        if (is_array($key)) {
            foreach ($key as $name => $current) {
                $this->session()->flash($name, $current);
            }
            return $this;
        }
        $this->session()->flash($key, $value);
        return $this;
    }

    /**
     * @param array<string, mixed>|null $input
     * @return $this
     */
    public function withInput(?array $input = null)
    {
        if ($input === null) {
            $request = $this->app !== null && $this->app->bound('request') ? $this->app->make('request') : null;
            $input = $request !== null ? $request->all() : [];
        }
        unset($input['_token'], $input['password'], $input['password_confirmation']);
        $this->session()->flashInput($input);
        return $this;
    }

    /**
     * @param \Kite\Support\MessageBag|array<string, string|array<int, string>> $errors
     * @param string $key
     * @return $this
     */
    public function withErrors($errors, $key = 'errors')
    {
        $messages = $errors instanceof MessageBag ? $errors->toArray() : (array) $errors;
        $this->session()->flash($key, $messages);
        return $this;
    }

    /**
     * @param string $status
     * @param string|null $message
     * @return $this
     */
    public function withStatus($status, $message = null)
    {
        $this->session()->flash($message === null ? 'status' : $status, $message === null ? $status : $message);
        return $this;
    }
}
