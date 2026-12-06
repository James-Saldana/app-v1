<?php

use Kite\Http\Request;
use Kite\Http\Response;

return [
    'request normalizes uri and method' => function () {
        $r = new Request('get', 'users/5/');
        eq('GET', $r->method(), 'method uppercased');
        eq('/users/5', $r->path(), 'uri trimmed');
    },

    'root path stays root' => function () {
        eq('/', (new Request('GET', '/'))->path(), 'root path');
        eq('/', (new Request('GET', ''))->path(), 'empty path');
    },

    'query, input and post accessors' => function () {
        $r = new Request('POST', '/x', ['q' => '1'], ['name' => 'bob'], [], [], []);
        eq('1', $r->query('q'), 'query');
        eq('bob', $r->input('name'), 'input from body');
        eq('1', $r->input('q'), 'input from query');
        eq('bob', $r->post('name'), 'post');
        eq('dflt', $r->input('missing', 'dflt'), 'default applied');
        eq(['q' => '1', 'name' => 'bob'], $r->all(), 'all merges');
    },

    'headers are case-insensitive' => function () {
        $r = new Request('GET', '/', [], [], ['Content-Type' => 'application/json']);
        eq('application/json', $r->header('content-type'), 'lowercase lookup');
        eq('application/json', $r->header('CONTENT-TYPE'), 'uppercase lookup');
        eq(null, $r->header('x-missing'), 'missing header');
    },

    'isMethod and isAjax' => function () {
        $r = new Request('POST', '/', [], [], ['X-Requested-With' => 'XMLHttpRequest']);
        ok($r->isMethod('post'), 'isMethod');
        ok($r->isAjax(), 'isAjax');
    },

    'response carries status, headers and content' => function () {
        $r = new Response('hi', 201, ['X-A' => 'b']);
        eq(201, $r->getStatusCode(), 'status');
        eq('Created', $r->statusText(), 'status text');
        eq('b', $r->getHeaders()['X-A'], 'header');
        eq('hi', $r->getContent(), 'content');
    },

    'json response encodes data' => function () {
        $r = Response::json(['a' => 1], 202);
        eq(202, $r->getStatusCode(), 'status');
        eq('application/json', $r->getHeaders()['Content-Type'], 'content type');
        eq('{"a":1}', $r->getContent(), 'encoded');
    },

    'fluent mutators' => function () {
        $r = (new Response())->withHeader('X-1', 'a')->setContent('c')->setStatusCode(404);
        eq('a', $r->getHeaders()['X-1'], 'header set');
        eq('c', $r->getContent(), 'content set');
        eq(404, $r->getStatusCode(), 'status set');
    },
];
