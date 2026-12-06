<?php

use Kite\Container\Container;
use Kite\Container\ContainerException;

class ContainerDepA
{
}

class ContainerDepB
{
    /** @var ContainerDepA */
    public $a;

    public function __construct(ContainerDepA $a)
    {
        $this->a = $a;
    }
}

return [
    'bind and make a closure' => function () {
        $c = new Container();
        $c->bind('foo', function () {
            return new stdClass();
        });
        ok($c->make('foo') instanceof stdClass, 'closure binding resolves');
    },

    'bind defaults to the abstract class name' => function () {
        $c = new Container();
        $c->bind(ContainerDepA::class);
        ok($c->make(ContainerDepA::class) instanceof ContainerDepA, 'self binding resolves');
    },

    'singleton shares one instance' => function () {
        $c = new Container();
        $c->singleton('shared', function () {
            return new stdClass();
        });
        ok($c->make('shared') === $c->make('shared'), 'same instance returned');
    },

    'non-shared binding returns new instances' => function () {
        $c = new Container();
        $c->bind('plain', function () {
            return new stdClass();
        });
        ok($c->make('plain') !== $c->make('plain'), 'different instances returned');
    },

    'instance is returned as-is' => function () {
        $c = new Container();
        $obj = new stdClass();
        $c->instance('inst', $obj);
        ok($c->make('inst') === $obj, 'instance returned directly');
        ok($c->bound('inst'), 'bound reports true');
    },

    'autowiring resolves constructor dependencies' => function () {
        $c = new Container();
        $b = $c->make(ContainerDepB::class);
        ok($b->a instanceof ContainerDepA, 'dependency injected');
    },

    'call injects class hints and named primitives' => function () {
        $c = new Container();
        $result = $c->call(function (ContainerDepA $a, $name) {
            return $name . ':' . get_class($a);
        }, ['name' => 'x']);
        eq('x:ContainerDepA', $result, 'call resolved both parameters');
    },

    'call supports Class@method strings' => function () {
        $c = new Container();
        $c->bind('svc', function () {
            return new class () {
                public function greet($who)
                {
                    return 'hi ' . $who;
                }
            };
        });
        eq('hi bob', $c->call('svc@greet', ['who' => 'bob']), 'string action resolved');
    },

    'array access works' => function () {
        $c = new Container();
        $c['thing'] = function () {
            return 'made';
        };
        eq('made', $c['thing'], 'offsetGet resolves');
        ok(isset($c['thing']), 'offsetExists');
    },

    'aliases resolve to the abstract' => function () {
        $c = new Container();
        $c->singleton('real', function () {
            return new stdClass();
        });
        $c->alias('real', 'alias.name');
        ok($c->make('alias.name') === $c->make('real'), 'alias resolves to same singleton');
    },

    'unresolvable dependency throws' => function () {
        $c = new Container();
        $thrown = false;
        try {
            $c->call(function (stdClass $a, $missing) {
            });
        } catch (ContainerException $e) {
            $thrown = true;
        }
        ok($thrown, 'ContainerException thrown for unresolvable primitive');
    },
];
