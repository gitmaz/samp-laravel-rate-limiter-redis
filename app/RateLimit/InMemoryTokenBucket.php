<?php

namespace App\RateLimit;

/**
 * In-memory token bucket — used in tests / when USE_IN_MEMORY=true.
 */
class InMemoryTokenBucket
{
    /** @var array<string, array{tokens: float, lastRefillMs: int}> */
    private static array $buckets = [];

    // Matches the Node test pattern: bucket state should be clearable for deterministic tests.
    public static function _clear(): void
    {
        self::$buckets = [];
    }

    public function check(string $key): array
    {
        $capacity   = (int)   config('ratelimit.capacity', 10);
        $refillRate = (float) config('ratelimit.refill_rate', 2);
        $nowMs      = (int)   (microtime(true) * 1000);

        if (! isset(self::$buckets[$key])) {
            self::$buckets[$key] = ['tokens' => $capacity, 'lastRefillMs' => $nowMs];
        }

        $b       = &self::$buckets[$key];
        $deltaMs = $nowMs - $b['lastRefillMs'];
        if ($deltaMs > 0) {
            $refill        = ($deltaMs / 1000) * $refillRate;
            $b['tokens']   = min($capacity, $b['tokens'] + $refill);
        }
        $b['lastRefillMs'] = $nowMs;

        if ($b['tokens'] >= 1) {
            $b['tokens'] -= 1;
            return ['allowed' => true, 'remaining' => $b['tokens'], 'retryAfterMs' => 0];
        }

        $needed       = 1 - $b['tokens'];
        $retryAfterMs = $refillRate > 0 ? (int) ceil(($needed / $refillRate) * 1000) : 60000;

        return ['allowed' => false, 'remaining' => $b['tokens'], 'retryAfterMs' => $retryAfterMs];
    }
}
