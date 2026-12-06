<?php

require __DIR__ . '/bootstrap.php';

$files = glob(__DIR__ . '/*Test.php');
sort($files);

$pass = 0;
$fail = 0;
$failures = [];

foreach ($files as $file) {
    $tests = require $file;
    foreach ($tests as $name => $test) {
        try {
            $test();
            $pass++;
            echo '.';
        } catch (Throwable $e) {
            $fail++;
            $failures[] = basename($file) . ' :: ' . $name . PHP_EOL . '    ' . $e->getMessage();
            echo 'F';
        }
    }
}

echo PHP_EOL . PHP_EOL;
foreach ($failures as $failure) {
    echo 'FAIL: ' . $failure . PHP_EOL;
}
echo 'Passed: ' . $pass . ', Failed: ' . $fail . PHP_EOL;
exit($fail > 0 ? 1 : 0);
