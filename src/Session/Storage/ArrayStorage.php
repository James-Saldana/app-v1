<?php

namespace Kite\Session\Storage;

class ArrayStorage implements SessionStorage
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes;

    /**
     * @var string|null
     */
    protected $id;

    /**
     * @param array<string, mixed> $attributes
     * @param string|null $id
     */
    public function __construct(array $attributes = [], $id = null)
    {
        $this->attributes = $attributes;
        $this->id = $id;
    }

    /**
     * @return array<string, mixed>
     */
    public function load()
    {
        return $this->attributes;
    }

    /**
     * @param array<string, mixed> $attributes
     * @return void
     */
    public function save(array $attributes)
    {
        $this->attributes = $attributes;
    }

    /**
     * @return void
     */
    public function flush()
    {
        $this->attributes = [];
    }

    /**
     * @return string
     */
    public function getId()
    {
        if ($this->id === null) {
            $this->id = bin2hex(random_bytes(16));
        }
        return $this->id;
    }

    /**
     * @return string
     */
    public function regenerate()
    {
        $this->id = bin2hex(random_bytes(16));
        return $this->id;
    }
}
