<?php

namespace App\Console;

use Kite\Console\Command;

class GreetCommand extends Command
{
    protected $signature = 'greet {name=World : Who to greet} {--shout : Shout the greeting}';
    protected $description = 'Greet someone from the console';

    public function handle()
    {
        $greeting = $this->app->make('greeter')->greet($this->argument('name'));
        if ($this->option('shout')) {
            $greeting = strtoupper($greeting);
        }
        $this->info($greeting);
        return 0;
    }
}
