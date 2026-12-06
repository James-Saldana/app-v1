<?php

namespace Kite\Config;

use ArrayAccess;
use Kite\Support\Arr;

class Repository implements ArrayAccess
{
    /**
     * @var array<string, mixed>
     */
    protected $items = [];

    /**
     * @param array<string, mixed> $items
     */
    public function __construct(array $items = [])
    {
        $this->items = $items;
    }

    /**
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get($key, $default = null)
    {
        return Arr::get($this->items, $key, $default);
    }

    /**
     * @param string|array<string, mixed> $key
     * @param mixed $value
     */
    public function set($key, $value = null)
    {
        if (is_array($key)) {
            foreach ($key as $inner => $item) {
                Arr::set($this->items, $inner, $item);
            }
            return;
        }
        Arr::set($this->items, $key, $value);
    }

    /**
     * @param string $key
     * @return bool
     */
    public function has($key)
    {
        return Arr::has($this->items, $key);
    }

    /**
     * @return array<string, mixed>
     */
    public function all()
    {
        return $this->items;
    }

    public function offsetExists($key)
    {
        return $this->has($key);
    }

    public function offsetGet($key)
    {
        return $this->get($key);
    }

    public function offsetSet($key, $value)
    {
        $this->set($key, $value);
    }

    public function offsetUnset($key)
    {
        $this->set($key, null);
    }
}
