<?php

namespace App\RateLimit;

use Illuminate\Support\Facades\Redis;

/**
 * Atomic token bucket using a Lua script — same algorithm as the Node.js implementation.
 */
class RedisTokenBucket
{
    private const LUA = <<<'LUA'
local key = KEYS[1]
local capacity = tonumber(ARGV[1])
local refillRate = tonumber(ARGV[2])
local nowMs = tonumber(ARGV[3])

local tokens = redis.call('HGET', key, 'tokens')
local last   = redis.call('HGET', key, 'lastRefillMs')

if tokens == false or tokens == nil then
    tokens = capacity
    last   = nowMs
end

tokens = tonumber(tokens)
last   = tonumber(last)

local deltaMs = nowMs - last
if deltaMs > 0 then
    local refill = (deltaMs / 1000) * refillRate
    tokens = math.min(capacity, tokens + refill)
end

local retryAfterMs = 0
local allowed = 0
if tokens >= 1 then
    tokens  = tokens - 1
    allowed = 1
else
    local needed = 1 - tokens
    if refillRate > 0 then
        retryAfterMs = math.ceil((needed / refillRate) * 1000)
    else
        retryAfterMs = 60000
    end
end

redis.call('HSET', key, 'tokens', tokens, 'lastRefillMs', nowMs)
local expireMs = math.ceil((capacity / refillRate) * 1000) + 1000
if expireMs < 5000 then expireMs = 5000 end
redis.call('PEXPIRE', key, expireMs)

return {allowed, tokens, retryAfterMs}
LUA;

    public function check(string $key): array
    {
        $capacity   = (int)   config('ratelimit.capacity', 10);
        $refillRate = (float) config('ratelimit.refill_rate', 2);
        $nowMs      = (int)   (microtime(true) * 1000);

        $res = Redis::eval(self::LUA, 1, $key, $capacity, $refillRate, $nowMs);

        return [
            'allowed'       => (int) $res[0] === 1,
            'remaining'     => (float) $res[1],
            'retryAfterMs'  => (int) $res[2],
        ];
    }
}
