<?php

namespace Kite\View;

use ArrayAccess;
use Kite\Support\Arr;

class View implements ArrayAccess
{
    /**
     * @var \Kite\View\ViewFactory
     */
    protected $factory;

    /**
     * @var string
     */
    protected $name;

    /**
     * @var string
     */
    protected $path;

    /**
     * @var array<string, mixed>
     */
    protected $data;

    /**
     * @param \Kite\View\ViewFactory $factory
     * @param string $name
     * @param string $path
     * @param array<string, mixed> $data
     */
    public function __construct(ViewFactory $factory, $name, $path, array $data = [])
    {
        $this->factory = $factory;
        $this->name = $name;
        $this->path = $path;
        $this->data = $data;
    }

    /**
     * @return string
     */
    public function name()
    {
        return $this->name;
    }

    /**
     * @return string
     */
    public function getPath()
    {
        return $this->path;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData()
    {
        return $this->data;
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
                $this->data[$name] = $current;
            }
            return $this;
        }
        $this->data[$key] = $value;
        return $this;
    }

    /**
     * @return string
     */
    public function render()
    {
        return $this->factory->renderFile($this->path, $this->data);
    }

    /**
     * @return string
     */
    public function __toString()
    {
        return $this->render();
    }

    /**
     * @param string $key
     * @return bool
     */
    public function offsetExists($key)
    {
        return Arr::has($this->data, $key);
    }

    /**
     * @param string $key
     * @return mixed
     */
    public function offsetGet($key)
    {
        return Arr::get($this->data, $key);
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function offsetSet($key, $value)
    {
        $this->with($key, $value);
    }

    /**
     * @param string $key
     * @return void
     */
    public function offsetUnset($key)
    {
        unset($this->data[$key]);
    }
}
