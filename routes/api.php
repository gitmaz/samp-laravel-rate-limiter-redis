<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['ok' => true]));

Route::middleware(\App\Http\Middleware\RateLimiterMiddleware::class)
    ->get('/v1/ping', fn () => response()->json(['pong' => true]));
