<?php

use Kite\Console\Application as ConsoleApplication;
use Kite\Console\Command;
use Kite\Console\Output;
use Kite\Container\Container;

class GreetTestCommand extends Command
{
    protected $signature = 'greet {name=World : Who to greet} {--shout : Shout it} {--times=1 : Repeat count}';
    protected $description = 'Greet someone';

    public function handle()
    {
        $message = 'Hello, ' . $this->argument('name') . '!';
        if ($this->option('shout')) {
            $message = strtoupper($message);
        }
        $times = (int) $this->option('times');
        for ($i = 0; $i < $times; $i++) {
            $this->info($message);
        }
        return 0;
    }
}

class RequiredArgCommand extends Command
{
    protected $signature = 'need {req}';
    protected $description = 'Needs an argument';

    public function handle()
    {
        return 0;
    }
}

function makeConsole(&$stream)
{
    $stream = fopen('php://memory', 'r+');
    $console = new ConsoleApplication(new Container(), new Output($stream));
    return $console;
}

function streamContents($stream)
{
    rewind($stream);
    return stream_get_contents($stream);
}

return [
    'command name parsed from signature' => function () {
        eq('greet', (new GreetTestCommand())->getName(), 'name');
        eq('Greet someone', (new GreetTestCommand())->getDescription(), 'description');
    },

    'arguments and options are parsed from tokens' => function () {
        $console = makeConsole($stream);
        $console->add(new GreetTestCommand());
        $code = $console->run(['kite', 'greet', 'Ada', '--shout', '--times=2']);
        eq(0, $code, 'exit code');
        $out = streamContents($stream);
        eq(2, substr_count($out, 'HELLO, ADA!'), 'shouted twice');
    },

    'defaults apply when tokens are omitted' => function () {
        $console = makeConsole($stream);
        $console->add(new GreetTestCommand());
        $console->run(['kite', 'greet']);
        ok(strpos(streamContents($stream), 'Hello, World!') !== false, 'default name used');
    },

    'missing required argument fails with exit code 1' => function () {
        $console = makeConsole($stream);
        $console->add(new RequiredArgCommand());
        $code = $console->run(['kite', 'need']);
        eq(1, $code, 'exit code 1');
        ok(strpos(streamContents($stream), 'Missing required argument') !== false, 'error reported');
    },

    'unknown command lists available commands' => function () {
        $console = makeConsole($stream);
        $console->add(new GreetTestCommand());
        $code = $console->run(['kite', 'nope']);
        eq(1, $code, 'exit code 1');
        ok(strpos(streamContents($stream), 'greet') !== false, 'lists commands');
    },

    'bare run lists commands with exit code 0' => function () {
        $console = makeConsole($stream);
        $console->add(new GreetTestCommand());
        eq(0, $console->run(['kite']), 'list exits 0');
        ok(strpos(streamContents($stream), 'available commands') !== false, 'header printed');
    },
];
