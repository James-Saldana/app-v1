<?php

namespace Kite\Support;

class Env
{
    /**
     * @var array<string, mixed>
     */
    protected static $defaults = [];

    /**
     * @param string $path
     * @return void
     */
    public static function load($path)
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }
            $position = strpos($line, '=');
            if ($position === false) {
                continue;
            }
            $key = trim(substr($line, 0, $position));
            $value = trim(substr($line, $position + 1));
            if ($key === '') {
                continue;
            }
            static::set($key, static::parseValue($value));
        }
    }

    /**
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get($key, $default = null)
    {
        $value = getenv($key);
        if ($value === false) {
            $value = isset($_ENV[$key]) ? $_ENV[$key] : null;
        }
        if ($value === null) {
            if (array_key_exists($key, static::$defaults)) {
                return static::$defaults[$key];
            }
            return $default;
        }
        return static::parseValue($value);
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public static function set($key, $value)
    {
        static::$defaults[$key] = $value;
        $string = static::stringify($value);
        putenv($key . '=' . $string);
        $_ENV[$key] = $string;
        $_SERVER[$key] = $string;
    }

    /**
     * @param string $key
     * @return void
     */
    public static function forget($key)
    {
        unset(static::$defaults[$key], $_ENV[$key], $_SERVER[$key]);
        putenv($key);
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    protected static function parseValue($value)
    {
        if (!is_string($value)) {
            return $value;
        }
        if (strlen($value) > 1) {
            $first = $value[0];
            $last = substr($value, -1);
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                return substr($value, 1, -1);
            }
        }
        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'null':
            case '(null)':
                return null;
            case 'empty':
            case '(empty)':
                return '';
        }
        return $value;
    }

    /**
     * @param mixed $value
     * @return string
     */
    protected static function stringify($value)
    {
        if ($value === null) {
            return 'null';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        return (string) $value;
    }
}
