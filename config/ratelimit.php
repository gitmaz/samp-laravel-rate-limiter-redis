<?php

return [
    'capacity'      => (int)   env('RATE_LIMIT_CAPACITY', 10),
    'refill_rate'   => (float) env('RATE_LIMIT_REFILL_TOKENS_PER_SEC', 2),
    'key_by'        => env('RATE_LIMIT_KEY_BY', 'ip'),
    'use_in_memory' => filter_var(env('USE_IN_MEMORY', false), FILTER_VALIDATE_BOOLEAN),
];
