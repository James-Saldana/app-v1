<?php

namespace Kite\Session\Storage;

interface SessionStorage
{
    /**
     * @return array<string, mixed>
     */
    public function load();

    /**
     * @param array<string, mixed> $attributes
     * @return void
     */
    public function save(array $attributes);

    /**
     * @return void
     */
    public function flush();

    /**
     * @return string
     */
    public function getId();

    /**
     * @return string
     */
    public function regenerate();
}
