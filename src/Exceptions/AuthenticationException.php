<?php

namespace Kite\Exceptions;

class AuthenticationException extends \RuntimeException
{
    /**
     * @var array<int, string>
     */
    protected $guards;

    /**
     * @var string|null
     */
    protected $redirectTo;

    /**
     * @param string $message
     * @param array<int, string> $guards
     * @param string|null $redirectTo
     */
    public function __construct($message = 'Unauthenticated.', array $guards = [], $redirectTo = null)
    {
        parent::__construct($message);
        $this->guards = $guards;
        $this->redirectTo = $redirectTo;
    }

    /**
     * @return array<int, string>
     */
    public function guards()
    {
        return $this->guards;
    }

    /**
     * @return string|null
     */
    public function redirectTo()
    {
        return $this->redirectTo;
    }
}
