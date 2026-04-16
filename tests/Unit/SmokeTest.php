<?php

use App\RateLimit\InMemoryTokenBucket;

it('Rate limit bucket classes exist', function () {
    expect(class_exists(InMemoryTokenBucket::class))->toBeTrue();
});

