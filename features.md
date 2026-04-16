# Features — Design #7: Rate Limiting System (Laravel)

- Token bucket algorithm — capacity + refill rate configurable via `.env`
- Redis Lua script for atomicity (same as Node.js `EVAL` approach)
- In-memory fallback (`USE_IN_MEMORY=true`) for tests / no-Redis environments
- `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `Retry-After` headers
- 429 JSON response on exhaustion
- `RateLimiterMiddleware` applied per-route or globally
