<?php

use Kite\Config\Repository;
use Kite\Support\Arr;
use Kite\Support\Str;

return [
    'Arr::get supports dot notation and defaults' => function () {
        $a = ['x' => ['y' => ['z' => 5]]];
        eq(5, Arr::get($a, 'x.y.z'), 'nested get');
        eq('d', Arr::get($a, 'x.y.q', 'd'), 'default');
        eq($a, Arr::get($a, null), 'null key returns all');
    },

    'Arr::set writes nested keys' => function () {
        $a = [];
        Arr::set($a, 'a.b.c', 1);
        eq(['a' => ['b' => ['c' => 1]]], $a, 'nested set');
    },

    'Arr::has checks nested keys' => function () {
        $a = ['a' => ['b' => 1]];
        ok(Arr::has($a, 'a.b'), 'has nested');
        ok(!Arr::has($a, 'a.c'), 'missing nested');
    },

    'Str helpers' => function () {
        eq('FooBarBaz', Str::studly('foo_bar-baz'), 'studly');
        eq('fooBar', Str::camel('foo_bar'), 'camel');
        eq('foo_bar', Str::snake('FooBar'), 'snake');
        ok(Str::contains('hello world', 'world'), 'contains');
        ok(Str::startsWith('hello', 'he'), 'startsWith');
        ok(Str::endsWith('hello', 'lo'), 'endsWith');
        eq('HELLO', Str::upper('hello'), 'upper');
        eq('he…', Str::limit('hello', 2, '…'), 'limit');
    },

    'config repository get/set/has with dot notation' => function () {
        $repo = new Repository(['app' => ['name' => 'Kite']]);
        eq('Kite', $repo->get('app.name'), 'get');
        $repo->set('app.env', 'local');
        eq('local', $repo->get('app.env'), 'set');
        ok($repo->has('app.name'), 'has');
        ok(!$repo->has('app.missing'), 'has missing');
        eq('Kite', $repo['app.name'], 'array access');
    },
];
