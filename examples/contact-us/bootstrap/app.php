<?php

require_once dirname(__DIR__, 3) . '/autoload.php';

\Kite\Support\Env::load(dirname(__DIR__) . '/.env');

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$app = new \Kite\Application(dirname(__DIR__));

$app->singleton('http.kernel', function ($app) {
    return new \App\Http\Kernel($app);
});

return $app;
