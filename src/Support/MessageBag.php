<?php

namespace Kite\Support;

use ArrayAccess;
use Countable;

class MessageBag implements ArrayAccess, Countable
{
    /**
     * @var array<string, array<int, string>>
     */
    protected $messages = [];

    /**
     * @param array<string, string|array<int, string>> $messages
     */
    public function __construct(array $messages = [])
    {
        foreach ($messages as $key => $value) {
            foreach ((array) $value as $message) {
                $this->add($key, $message);
            }
        }
    }

    /**
     * @param string $key
     * @param string $message
     * @return $this
     */
    public function add($key, $message)
    {
        $key = (string) $key;
        if (!isset($this->messages[$key])) {
            $this->messages[$key] = [];
        }
        if (!in_array($message, $this->messages[$key], true)) {
            $this->messages[$key][] = (string) $message;
        }
        return $this;
    }

    /**
     * @param string $key
     * @param array<int, string> $messages
     * @return $this
     */
    public function merge($key, array $messages)
    {
        foreach ($messages as $message) {
            $this->add($key, $message);
        }
        return $this;
    }

    /**
     * @param string|null $key
     * @return array<int, string>
     */
    public function all($key = null)
    {
        if ($key !== null) {
            return isset($this->messages[$key]) ? $this->messages[$key] : [];
        }
        $all = [];
        foreach ($this->messages as $messages) {
            foreach ($messages as $message) {
                $all[] = $message;
            }
        }
        return $all;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function toArray()
    {
        return $this->messages;
    }

    /**
     * @param string $key
     * @return array<int, string>
     */
    public function get($key)
    {
        return $this->all($key);
    }

    /**
     * @param string|null $key
     * @param string $format
     * @return string
     */
    public function first($key = null, $format = ':message')
    {
        $messages = $key === null ? $this->all() : $this->all($key);
        if (count($messages) === 0) {
            return '';
        }
        return str_replace(':message', $messages[0], $format);
    }

    /**
     * @param string $key
     * @return bool
     */
    public function has($key)
    {
        return count($this->all($key)) > 0;
    }

    /**
     * @return bool
     */
    public function any()
    {
        return count($this->all()) > 0;
    }

    /**
     * @return bool
     */
    public function isEmpty()
    {
        return !$this->any();
    }

    /**
     * @return array<int, string>
     */
    public function keys()
    {
        return array_keys($this->messages);
    }

    /**
     * @return int
     */
    public function count()
    {
        return count($this->all());
    }

    /**
     * @param string $key
     * @return bool
     */
    public function offsetExists($key)
    {
        return $this->has($key);
    }

    /**
     * @param string $key
     * @return string
     */
    public function offsetGet($key)
    {
        return $this->first($key);
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function offsetSet($key, $value)
    {
        $this->add($key, (string) $value);
    }

    /**
     * @param string $key
     * @return void
     */
    public function offsetUnset($key)
    {
        unset($this->messages[$key]);
    }

    /**
     * @return string
     */
    public function __toString()
    {
        return $this->first();
    }
}
