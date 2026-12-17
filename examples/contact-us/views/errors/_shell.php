<?php
$code = isset($code) ? $code : 500;
$title = isset($title) ? $title : 'Error';
$message = isset($message) ? $message : 'An unexpected error occurred.';
$debug = isset($debug) ? (bool) $debug : false;
$exception = isset($exception) ? $exception : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($code) ?> — <?= e($title) ?></title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f4f5f7;
            color: #1c2024;
        }
        main { width: 100%; max-width: 40rem; background: #fff; border-radius: 12px; padding: 2rem; box-shadow: 0 12px 32px rgba(15, 23, 42, .08); }
        .code { margin: 0; font-size: .85rem; letter-spacing: .12em; text-transform: uppercase; color: #b42318; font-weight: 700; }
        h1 { margin: .5rem 0 .75rem; font-size: 1.5rem; }
        p { line-height: 1.55; }
        a { color: #1d4ed8; }
        pre {
            margin-top: 1.5rem;
            padding: 1rem;
            border-radius: 8px;
            background: #111827;
            color: #f9fafb;
            font-size: .78rem;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-word;
        }
    </style>
</head>
<body>
<main>
    <p class="code">Error <?= e($code) ?></p>
    <h1><?= e($title) ?></h1>
    <p><?= e($message) ?></p>
    <p><a href="/contact">Back to the contact page</a></p>
    <?php if ($debug && $exception instanceof \Throwable): ?>
        <pre><?= e(get_class($exception)) ?>: <?= e($exception->getMessage()) ?>&#10;<?= e($exception->getFile()) ?>:<?= e($exception->getLine()) ?>&#10;&#10;<?= e($exception->getTraceAsString()) ?></pre>
    <?php endif; ?>
</main>
</body>
</html>
