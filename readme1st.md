# samp-laravel-rate-limiter-redis

Laravel 11 — **Design #7: Rate Limiting** with token bucket + Redis Lua.

## Setup

```bash
cd maz/laravel/samp-laravel-rate-limiter-redis
composer install && cp .env.example .env && php artisan key:generate
docker compose up -d
```

## Run

```bash
php artisan serve --port=8000
```

## API Highlights

- `GET /api/v1/ping`
- Token bucket checks backed by Redis Lua (with in-memory fallback for tests)
- Returns standard rate-limit headers (`X-RateLimit-Limit`, `X-RateLimit-Remaining`)

## Test Matrix

| Scope | Command | Expected |
|---|---|---|
| Full suite | `composer test` | All tests pass |
| Deep parity (token bucket) | `vendor/bin/pest --filter="RateLimiterTest"` | First N requests succeed; next request returns `429` |

## Notes

- For quick manual check, send repeated requests to `/api/v1/ping`.
- Deep test coverage validates both allow and reject paths.
