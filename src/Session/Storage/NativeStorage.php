<?php

namespace Kite\Session\Storage;

use RuntimeException;

class NativeStorage implements SessionStorage
{
    /**
     * @var string
     */
    protected $name;

    /**
     * @var string|null
     */
    protected $savePath;

    /**
     * @var array<string, mixed>
     */
    protected $options;

    /**
     * @var bool
     */
    protected $started = false;

    /**
     * @param string $name
     * @param string|null $savePath
     * @param array<string, mixed> $options
     */
    public function __construct($name = 'kite_session', $savePath = null, array $options = [])
    {
        $this->name = $name;
        $this->savePath = $savePath;
        $this->options = $options;
    }

    /**
     * @return array<string, mixed>
     */
    public function load()
    {
        $this->start();
        return isset($_SESSION) && is_array($_SESSION) ? $_SESSION : [];
    }

    /**
     * @param array<string, mixed> $attributes
     * @return void
     */
    public function save(array $attributes)
    {
        $this->start();
        $_SESSION = $attributes;
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $this->started = false;
    }

    /**
     * @return void
     */
    public function flush()
    {
        $this->start();
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
        }
    }

    /**
     * @return string
     */
    public function getId()
    {
        $this->start();
        return (string) session_id();
    }

    /**
     * @return string
     */
    public function regenerate()
    {
        $this->start();
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            session_regenerate_id(true);
        }
        return (string) session_id();
    }

    /**
     * @return void
     */
    protected function start()
    {
        if ($this->started && session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;
            return;
        }
        if ($this->savePath !== null) {
            if (!is_dir($this->savePath) && !mkdir($this->savePath, 0775, true) && !is_dir($this->savePath)) {
                throw new RuntimeException('Unable to create the session directory [' . $this->savePath . '].');
            }
            session_save_path($this->savePath);
        }
        session_name($this->name);
        $lifetime = isset($this->options['lifetime']) ? (int) $this->options['lifetime'] : 0;
        $cookie = [
            'lifetime' => $lifetime > 0 ? $lifetime * 60 : 0,
            'path' => isset($this->options['path']) ? $this->options['path'] : '/',
            'domain' => isset($this->options['domain']) ? $this->options['domain'] : '',
            'secure' => isset($this->options['secure']) ? (bool) $this->options['secure'] : false,
            'httponly' => isset($this->options['http_only']) ? (bool) $this->options['http_only'] : true,
            'samesite' => isset($this->options['same_site']) ? $this->options['same_site'] : 'Lax',
        ];
        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params($cookie);
        } else {
            session_set_cookie_params($cookie['lifetime'], $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
        }
        if (!@session_start()) {
            throw new RuntimeException('Unable to start the session.');
        }
        $this->started = true;
    }
}
