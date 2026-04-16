<?php

use App\RateLimit\InMemoryTokenBucket;

beforeEach(function () {
    InMemoryTokenBucket::_clear();
});

it('allows first N requests then returns 429', function () {
    // Force in-memory mode + deterministic capacity/refill.
    config([
        'ratelimit.use_in_memory' => true,
        'ratelimit.capacity' => 2,
        'ratelimit.refill_rate' => 0,
    ]);

    // Keep IP stable so the bucket key matches.
    $serverVars = ['REMOTE_ADDR' => '1.2.3.4'];

    $r1 = $this->getJson('/api/v1/ping', [], $serverVars);
    $r1->assertOk();
    $r1->assertHeader('X-RateLimit-Remaining', '1');

    $r2 = $this->getJson('/api/v1/ping', [], $serverVars);
    $r2->assertOk();
    $r2->assertHeader('X-RateLimit-Remaining', '0');

    $r3 = $this->getJson('/api/v1/ping', [], $serverVars);
    $r3->assertStatus(429);
    $r3->assertJsonPath('error.code', 'RATE_LIMITED');
});

