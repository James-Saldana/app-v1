<?php

namespace Kite\Support;

class Str
{
    /**
     * @param string $value
     * @return string
     */
    public static function studly($value)
    {
        $value = str_replace(['-', '_'], ' ', $value);
        return str_replace(' ', '', ucwords($value));
    }

    /**
     * @param string $value
     * @return string
     */
    public static function camel($value)
    {
        return lcfirst(static::studly($value));
    }

    /**
     * @param string $value
     * @param string $delimiter
     * @return string
     */
    public static function snake($value, $delimiter = '_')
    {
        if (ctype_lower($value)) {
            return $value;
        }
        $value = preg_replace('/\s+/u', '', ucwords($value));
        $value = preg_replace('/(.)(?=[A-Z])/u', '$1' . $delimiter, $value);
        return strtolower($value);
    }

    /**
     * @param string $haystack
     * @param string $needle
     * @return bool
     */
    public static function contains($haystack, $needle)
    {
        return $needle !== '' && strpos($haystack, $needle) !== false;
    }

    /**
     * @param string $haystack
     * @param string $needle
     * @return bool
     */
    public static function startsWith($haystack, $needle)
    {
        return $needle === '' || strpos($haystack, $needle) === 0;
    }

    /**
     * @param string $haystack
     * @param string $needle
     * @return bool
     */
    public static function endsWith($haystack, $needle)
    {
        if ($needle === '') {
            return true;
        }
        return substr($haystack, -strlen($needle)) === $needle;
    }

    /**
     * @param string $value
     * @return string
     */
    public static function lower($value)
    {
        return strtolower($value);
    }

    /**
     * @param string $value
     * @return string
     */
    public static function upper($value)
    {
        return strtoupper($value);
    }

    /**
     * @param string $value
     * @param int $limit
     * @param string $end
     * @return string
     */
    public static function limit($value, $limit = 100, $end = '...')
    {
        if (strlen($value) <= $limit) {
            return $value;
        }
        return rtrim(substr($value, 0, $limit)) . $end;
    }

    /**
     * @param string $pattern
     * @param string $value
     * @return bool
     */
    public static function is($pattern, $value)
    {
        if ($pattern === $value) {
            return true;
        }
        $pattern = preg_quote($pattern, '#');
        $pattern = str_replace('\*', '.*', $pattern);
        return (bool) preg_match('#^' . $pattern . '\z#u', $value);
    }
}
