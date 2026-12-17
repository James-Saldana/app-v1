<?php

use Kite\Exceptions\ExceptionHandler;
use Kite\Http\Request;

function contact_app($logPath = null)
{
    putenv('API_TOKEN=test-token');
    $app = require dirname(__DIR__) . '/examples/contact-us/bootstrap/app.php';
    $config = $app->make('config');
    $config->set('session.driver', 'array');
    $config->set('auth.guards.api.token', 'test-token');
    $config->set('ratelimit.path', temp_dir('kite-contact-rl'));
    $path = $logPath !== null ? $logPath : temp_dir('kite-contact-log') . '/contact.log';
    $app->instance(\App\Support\ContactLog::class, new \App\Support\ContactLog($path));
    $app->boot();
    return $app;
}

function contact_token($app)
{
    $response = $app->handle(new Request('GET', '/contact'));
    preg_match('/name="_token" value="([^"]+)"/', $response->getContent(), $matches);
    return count($matches) > 1 ? $matches[1] : '';
}

function contact_post($app, array $data, array $headers = [])
{
    return $app->handle(new Request('POST', '/contact', [], $data, $headers));
}

function contact_api_post($app, array $data, array $headers = [])
{
    $headers = array_merge(['Accept' => 'application/json', 'Content-Type' => 'application/json'], $headers);
    return $app->handle(new Request('POST', '/api/contact', [], $data, $headers));
}

$valid = [
    'name' => 'Ada Lovelace',
    'email' => 'ada@example.com',
    'message' => 'I would like to know more about the Kite framework.',
];

return [
    'web contact page renders the form with csrf token' => function () {
        $app = contact_app();
        $response = $app->handle(new Request('GET', '/contact'));
        eq(200, $response->getStatusCode(), 'status');
        ok(strpos($response->getContent(), 'Contact Us') !== false, 'heading');
        ok(strpos($response->getContent(), 'name="_token"') !== false, 'csrf field');
        ok(strpos($response->getContent(), 'action="/contact"') !== false, 'form action');
    },

    'named routes resolve to urls' => function () {
        $app = contact_app();
        eq('/contact', $app->make('router')->url('contact.show'), 'show url');
        eq('/contact', $app->make('router')->url('contact.store'), 'store url');
        eq('/api/contact', $app->make('router')->url('api.contact.store'), 'api url');
    },

    'state changing requests without a token are rejected with 419' => function () {
        $app = contact_app();
        $response = contact_post($app, ['name' => 'Ada', 'email' => 'ada@example.com', 'message' => 'Long enough message.']);
        eq(419, $response->getStatusCode(), 'html status');
        ok(strpos($response->getContent(), 'Page expired') !== false, 'error view');

        $json = contact_post($app, ['name' => 'Ada'], ['Accept' => 'application/json']);
        eq(419, $json->getStatusCode(), 'json status');
        eq('application/json', $json->getHeaders()['Content-Type'], 'json content type');
        ok(strpos($json->getContent(), 'message') !== false, 'json body');
    },

    'invalid web submission redirects back with errors and old input' => function () {
        $app = contact_app();
        $token = contact_token($app);
        $response = contact_post($app, [
            '_token' => $token,
            'name' => 'A',
            'email' => 'not-an-email',
            'message' => 'short',
        ]);
        eq(302, $response->getStatusCode(), 'redirect status');
        eq('/contact', $response->getHeaders()['Location'], 'redirects back');

        $page = $app->handle(new Request('GET', '/contact'));
        ok(strpos($page->getContent(), 'Please fix the following') !== false, 'error summary');
        ok(strpos($page->getContent(), 'valid email address') !== false, 'email error');
        ok(strpos($page->getContent(), 'Please write at least 10 characters') !== false, 'custom message');
        ok(strpos($page->getContent(), 'value="A"') !== false, 'old input retained');
    },

    'valid web submission flashes a status for one request' => function () use ($valid) {
        $logPath = temp_dir('kite-contact-log') . '/contact.log';
        $app = contact_app($logPath);
        $token = contact_token($app);
        $response = contact_post($app, array_merge(['_token' => $token], $valid));
        eq(302, $response->getStatusCode(), 'redirect status');

        $page = $app->handle(new Request('GET', '/contact'));
        ok(strpos($page->getContent(), 'Thanks, Ada Lovelace!') !== false, 'status flashed');

        $next = $app->handle(new Request('GET', '/contact'));
        ok(strpos($next->getContent(), 'Thanks, Ada Lovelace!') === false, 'status aged out');

        ok(is_file($logPath), 'contact log written');
        $lines = file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        eq(1, count($lines), 'one log entry');
        $entry = json_decode($lines[0], true);
        eq('web', $entry['channel'], 'web channel');
        eq('ada@example.com', $entry['contact']['email'], 'logged email');
    },

    'unknown routes use the 404 error view or json' => function () {
        $app = contact_app();
        $response = $app->handle(new Request('GET', '/missing'));
        eq(404, $response->getStatusCode(), 'status');
        ok(strpos($response->getContent(), 'Page not found') !== false, 'error view');

        $json = $app->handle(new Request('GET', '/missing', [], [], ['Accept' => 'application/json']));
        eq(404, $json->getStatusCode(), 'json status');
        $payload = json_decode($json->getContent(), true);
        eq('Not Found', $payload['message'], 'json message');
    },

    'wrong method reports 405 with an allow header' => function () {
        $app = contact_app();
        $response = $app->handle(new Request('GET', '/api/contact', [], [], ['Accept' => 'application/json']));
        eq(405, $response->getStatusCode(), 'status');
        eq('POST', $response->getHeaders()['Allow'], 'allow header');
    },

    'api requires a bearer token' => function () use ($valid) {
        $app = contact_app();
        $response = contact_api_post($app, $valid);
        eq(401, $response->getStatusCode(), 'status');
        $payload = json_decode($response->getContent(), true);
        eq('Unauthenticated.', $payload['message'], 'message');
        eq('Bearer', $response->getHeaders()['WWW-Authenticate'], 'challenge');

        $rejected = contact_api_post($app, $valid, ['Authorization' => 'Bearer wrong']);
        eq(401, $rejected->getStatusCode(), 'wrong token rejected');
    },

    'api validation failures return 422 json with errors' => function () {
        $app = contact_app();
        $response = contact_api_post(
            $app,
            ['name' => 'A', 'email' => 'nope', 'message' => 'short'],
            ['Authorization' => 'Bearer test-token']
        );
        eq(422, $response->getStatusCode(), 'status');
        $payload = json_decode($response->getContent(), true);
        eq('The given data was invalid.', $payload['message'], 'message');
        ok(isset($payload['errors']['name']), 'name errors');
        ok(isset($payload['errors']['email']), 'email errors');
        ok(isset($payload['errors']['message']), 'message errors');
    },

    'api accepts valid payloads with 201 and rate limit headers' => function () use ($valid) {
        $logPath = temp_dir('kite-contact-log') . '/contact.log';
        $app = contact_app($logPath);
        $response = contact_api_post($app, $valid, ['Authorization' => 'Bearer test-token']);
        eq(201, $response->getStatusCode(), 'status');
        eq('application/json', $response->getHeaders()['Content-Type'], 'content type');
        eq('60', $response->getHeaders()['X-RateLimit-Limit'], 'named limiter limit');
        eq('59', $response->getHeaders()['X-RateLimit-Remaining'], 'named limiter remaining');

        $payload = json_decode($response->getContent(), true);
        eq('Contact message received.', $payload['message'], 'message');
        eq('ada@example.com', $payload['data']['email'], 'echoed data');

        $lines = file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $entry = json_decode($lines[0], true);
        eq('api', $entry['channel'], 'api channel');
    },

    'server errors hide details unless debugging is enabled' => function () {
        $app = contact_app();
        $request = new Request('GET', '/contact');
        $failure = new RuntimeException('database exploded');

        $quiet = (new ExceptionHandler(false, $app))->render($request, $failure);
        eq(500, $quiet->getStatusCode(), 'status');
        ok(strpos($quiet->getContent(), 'Server error') !== false, 'error view');
        ok(strpos($quiet->getContent(), 'database exploded') === false, 'details hidden');

        $verbose = (new ExceptionHandler(true, $app))->render($request, $failure);
        eq(500, $verbose->getStatusCode(), 'debug status');
        ok(strpos($verbose->getContent(), 'database exploded') !== false, 'details shown in debug');

        $json = (new ExceptionHandler(true, $app))->render(
            new Request('GET', '/contact', [], [], ['Accept' => 'application/json']),
            $failure
        );
        eq(500, $json->getStatusCode(), 'json status');
        $payload = json_decode($json->getContent(), true);
        eq('database exploded', $payload['message'], 'debug message');
        eq('RuntimeException', $payload['exception'], 'exception class');
    },

    'controllers keep validation out of their handlers' => function () {
        $source = file_get_contents(dirname(__DIR__) . '/examples/contact-us/src/Http/Controllers/ContactController.php');
        ok(strpos($source, 'try') === false, 'web controller has no try/catch');
        $api = file_get_contents(dirname(__DIR__) . '/examples/contact-us/src/Http/Controllers/Api/ContactController.php');
        ok(strpos($api, 'try') === false, 'api controller has no try/catch');
    },
];
