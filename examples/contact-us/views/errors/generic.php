<?php
$code = isset($status) ? $status : (isset($code) ? $code : 500);
$title = isset($title) ? $title : 'Request failed';
$message = isset($message) ? $message : 'The request could not be completed.';
require __DIR__ . '/_shell.php';
