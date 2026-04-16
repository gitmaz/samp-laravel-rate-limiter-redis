# Developer Notes - Laravel Rate Limiter

## Core Snippets

```php
// app/RateLimit/RedisTokenBucket.php
$res = Redis::eval(self::LUA, 1, $key, $capacity, $refillRate, $nowMs);
return [
    'allowed' => (int) $res[0] === 1,
    'remaining' => (float) $res[1],
    'retryAfterMs' => (int) $res[2],
];
```

```php
// app/Http/Middleware/RateLimiterMiddleware.php
if (! $result['allowed']) {
    return response()->json(['error' => ['code' => 'RATE_LIMITED']], 429);
}
$response->headers->set('X-RateLimit-Remaining', max(0, (int) $result['remaining']));
```

## Why It Matters

- Redis Lua keeps token updates atomic under concurrency.
- Middleware centralizes response shape and rate-limit headers.
- In-memory fallback keeps tests deterministic without Redis.

## Test Mapping

- `RateLimiterTest` validates allow-then-block behavior and headers.
- Smoke feature test confirms route/middleware wiring.
