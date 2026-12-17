<?php

namespace Kite\Http\Middleware;

use InvalidArgumentException;
use Kite\Exceptions\ThrottleRequestsException;
use Kite\Http\Middleware;
use Kite\Http\Request;
use Kite\Http\Response;
use Kite\RateLimiting\RateLimiter;

class ThrottleRequests implements Middleware
{
    /**
     * @var \Kite\RateLimiting\RateLimiter
     */
    protected $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    /**
     * @param Request $request
     * @param callable $next
     * @param string|int $maxAttempts
     * @param string|int $decayMinutes
     * @param string $prefix
     * @return mixed
     */
    public function handle(Request $request, callable $next, $maxAttempts = 60, $decayMinutes = 1, $prefix = '')
    {
        $limits = $this->resolveLimits($request, $maxAttempts, $decayMinutes);
        $signature = $this->resolveRequestSignature($request);
        $headers = [];
        foreach ($limits as $index => $limit) {
            $result = $this->limiter->attempt($prefix . $signature . '|' . $index, $limit[0], $limit[1]);
            $headers = $this->buildHeaders($limit[0], $result['remaining'], $result['reset']);
            if (!$result['allowed']) {
                throw new ThrottleRequestsException(
                    'Too Many Requests.',
                    $this->buildHeaders($limit[0], 0, $result['reset'], $result['retryAfter'])
                );
            }
        }
        $response = $next($request);
        if (!$response instanceof Response) {
            $response = new Response(is_scalar($response) ? (string) $response : (string) json_encode($response));
        }
        foreach ($headers as $name => $value) {
            $response->withHeader($name, $value);
        }
        return $response;
    }

    /**
     * @param Request $request
     * @param string|int $maxAttempts
     * @param string|int $decayMinutes
     * @return array<int, array{0: int, 1: int}>
     */
    protected function resolveLimits(Request $request, $maxAttempts, $decayMinutes)
    {
        if (!is_numeric($maxAttempts)) {
            $callback = $this->limiter->limiter((string) $maxAttempts);
            if ($callback === null) {
                throw new InvalidArgumentException("Rate limiter [{$maxAttempts}] is not defined.");
            }
            return $this->normalizeLimits($callback($request));
        }
        $decaySeconds = ((int) $decayMinutes) * 60;
        if ($decaySeconds <= 0) {
            $decaySeconds = 60;
        }
        return [[max(1, (int) $maxAttempts), $decaySeconds]];
    }

    /**
     * @param mixed $limits
     * @return array<int, array{0: int, 1: int}>
     */
    protected function normalizeLimits($limits)
    {
        if (!is_array($limits) || count($limits) === 0) {
            throw new InvalidArgumentException('A rate limiter must return a limit array.');
        }
        if (is_array(reset($limits))) {
            $normalized = [];
            foreach ($limits as $limit) {
                $normalized[] = [max(1, (int) $limit[0]), max(1, (int) (isset($limit[1]) ? $limit[1] : 60))];
            }
            return $normalized;
        }
        return [[max(1, (int) $limits[0]), max(1, (int) (isset($limits[1]) ? $limits[1] : 60))]];
    }

    /**
     * @param Request $request
     * @return string
     */
    protected function resolveRequestSignature(Request $request)
    {
        $token = $request->bearerToken();
        if (is_string($token) && $token !== '') {
            return 'token:' . sha1($token);
        }
        $ip = $request->ip();
        if (!is_string($ip) || $ip === '') {
            $ip = 'unknown';
        }
        return 'ip:' . sha1($ip);
    }

    /**
     * @param int $limit
     * @param int $remaining
     * @param int $reset
     * @param int|null $retryAfter
     * @return array<string, string>
     */
    protected function buildHeaders($limit, $remaining, $reset, $retryAfter = null)
    {
        $headers = [
            'X-RateLimit-Limit' => (string) $limit,
            'X-RateLimit-Remaining' => (string) max(0, (int) $remaining),
            'X-RateLimit-Reset' => (string) (int) $reset,
        ];
        if ($retryAfter !== null) {
            $headers['Retry-After'] = (string) max(0, (int) $retryAfter);
        }
        return $headers;
    }
}
