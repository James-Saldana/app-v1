<?php

namespace App;

class Greeter
{
    /**
     * @param string $name
     * @return string
     */
    public function greet($name)
    {
        return 'Hello, ' . $name . '!';
    }
}
