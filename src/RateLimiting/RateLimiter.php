<?php

namespace Kite\RateLimiting;

class RateLimiter
{
    /**
     * @var \Kite\RateLimiting\FileStore
     */
    protected $store;

    /**
     * @var array<string, callable>
     */
    protected $limiters = [];

    /**
     * @param \Kite\RateLimiting\FileStore $store
     */
    public function __construct(FileStore $store)
    {
        $this->store = $store;
    }

    /**
     * @return \Kite\RateLimiting\FileStore
     */
    public function store()
    {
        return $this->store;
    }

    /**
     * @param string $name
     * @param callable $callback
     * @return $this
     */
    public function for($name, callable $callback)
    {
        $this->limiters[$name] = $callback;
        return $this;
    }

    /**
     * @param string $name
     * @return callable|null
     */
    public function limiter($name)
    {
        return isset($this->limiters[$name]) ? $this->limiters[$name] : null;
    }

    /**
     * @return array<string, callable>
     */
    public function limiters()
    {
        return $this->limiters;
    }

    /**
     * @param string $key
     * @param int $decaySeconds
     * @return int
     */
    public function hit($key, $decaySeconds = 60)
    {
        $record = $this->store->increment($key, $decaySeconds);
        return $record['count'];
    }

    /**
     * @param string $key
     * @return int
     */
    public function attempts($key)
    {
        $record = $this->store->get($key);
        return $record === null ? 0 : $record['count'];
    }

    /**
     * @param string $key
     * @param int $maxAttempts
     * @return bool
     */
    public function tooManyAttempts($key, $maxAttempts)
    {
        return $this->attempts($key) >= $maxAttempts;
    }

    /**
     * @param string $key
     * @param int $maxAttempts
     * @return int
     */
    public function remaining($key, $maxAttempts)
    {
        return max(0, $maxAttempts - $this->attempts($key));
    }

    /**
     * @param string $key
     * @return int
     */
    public function availableIn($key)
    {
        $record = $this->store->get($key);
        if ($record === null) {
            return 0;
        }
        return max(0, $record['reset'] - time());
    }

    /**
     * @param string $key
     * @param int $maxAttempts
     * @param int $decaySeconds
     * @return array{key: string, count: int, allowed: bool, remaining: int, retryAfter: int, reset: int}
     */
    public function attempt($key, $maxAttempts, $decaySeconds)
    {
        $record = $this->store->increment($key, $decaySeconds);
        $maxAttempts = max(1, (int) $maxAttempts);
        $count = $record['count'];
        return [
            'key' => $key,
            'count' => $count,
            'allowed' => $count <= $maxAttempts,
            'remaining' => max(0, $maxAttempts - $count),
            'retryAfter' => max(0, $record['reset'] - time()),
            'reset' => $record['reset'],
        ];
    }

    /**
     * @param string $key
     * @return void
     */
    public function reset($key)
    {
        $this->store->delete($key);
    }
}
