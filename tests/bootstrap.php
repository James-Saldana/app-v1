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
