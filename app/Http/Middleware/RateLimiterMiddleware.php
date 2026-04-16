<?php

namespace App\Http\Middleware;

use App\RateLimit\InMemoryTokenBucket;
use App\RateLimit\RedisTokenBucket;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RateLimiterMiddleware
{
    public function __construct(
        private readonly RedisTokenBucket    $redis,
        private readonly InMemoryTokenBucket $inMemory,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $key    = 'rl:tb:ip:' . ($request->ip() ?? 'unknown');
        $result = config('ratelimit.use_in_memory')
            ? $this->inMemory->check($key)
            : $this->redis->check($key);

        if (! $result['allowed']) {
            $retryAfterSec = max(1, (int) ceil($result['retryAfterMs'] / 1000));
            return response()->json([
                'error' => ['code' => 'RATE_LIMITED', 'message' => 'Too many requests. Retry later.'],
            ], 429)->withHeaders(['Retry-After' => $retryAfterSec]);
        }

        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit',     config('ratelimit.capacity'));
        $response->headers->set('X-RateLimit-Remaining', max(0, (int) $result['remaining']));

        return $response;
    }
}
