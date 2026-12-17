<?php

require dirname(__DIR__) . '/autoload.php';

function ok($condition, $message)
{
    if (!$condition) {
        throw new Exception('Assertion failed: ' . $message);
    }
}

function eq($expected, $actual, $message = '')
{
    if ($expected !== $actual) {
        throw new Exception(
            'Assertion failed' . ($message !== '' ? ' (' . $message . ')' : '')
            . ' — expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true)
        );
    }
}

function throws($expected, callable $callback)
{
    try {
        $callback();
    } catch (Throwable $e) {
        if (!$e instanceof $expected) {
            throw new Exception('Expected ' . $expected . ', got ' . get_class($e) . ': ' . $e->getMessage());
        }
        return $e;
    }
    throw new Exception('Expected ' . $expected . ' to be thrown, nothing was thrown.');
}

function temp_dir($prefix)
{
    $path = sys_get_temp_dir() . '/' . $prefix . '-' . bin2hex(random_bytes(6));
    if (!is_dir($path)) {
        mkdir($path, 0775, true);
    }
    return $path;
}
