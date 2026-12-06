<?php

namespace Kite\Console;

use Kite\Container\Container;
use Throwable;

class Application
{
    /**
     * @var \Kite\Container\Container
     */
    protected $container;

    /**
     * @var array<string, Command>
     */
    protected $commands = [];

    /**
     * @var Output
     */
    protected $output;

    /**
     * @param \Kite\Container\Container $container
     * @param Output|null $output
     */
    public function __construct(Container $container, Output $output = null)
    {
        $this->container = $container;
        $this->output = $output !== null ? $output : new Output();
    }

    /**
     * @param Command $command
     * @return Command
     */
    public function add(Command $command)
    {
        $command->setOutput($this->output);
        $command->setApplication($this->container);
        $this->commands[$command->getName()] = $command;
        return $command;
    }

    /**
     * @param string $name
     * @return bool
     */
    public function has($name)
    {
        return isset($this->commands[$name]);
    }

    /**
     * @return array<string, Command>
     */
    public function all()
    {
        return $this->commands;
    }

    /**
     * @param array<int, string>|null $argv
     * @return int
     */
    public function run(array $argv = null)
    {
        if ($argv === null) {
            $argv = isset($_SERVER['argv']) ? $_SERVER['argv'] : [];
        }
        $tokens = array_values(array_slice($argv, 1));
        $name = isset($tokens[0]) ? array_shift($tokens) : 'list';
        if (!isset($this->commands[$name])) {
            $this->output->line('Kite console — available commands:');
            foreach ($this->commands as $command) {
                $this->output->line('  ' . $command->getName() . ' — ' . $command->getDescription());
            }
            return $name === 'list' ? 0 : 1;
        }
        try {
            return $this->commands[$name]->run($tokens, $this->output);
        } catch (Throwable $e) {
            $this->output->error(get_class($e) . ': ' . $e->getMessage());
            return 1;
        }
    }
}
