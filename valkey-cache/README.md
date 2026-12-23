# Caching with Valkey on Laravel Cloud (Laravel Go)

A small Laravel Go app with one slow question, "which pages were viewed most in
the last 30 days", answered from a million rows in Postgres and cached in Valkey.
Used in the tutorial
[Caching with Valkey on Laravel Cloud, measured](https://uranus.com.br/blog/valkey-cache-on-laravel-cloud).

| Piece | Where |
| --- | --- |
| The query and the cache | `stats/stats.go` (`cache.Flexible`, `cache.Lock`) |
| Routes | `GET /api/top-pages`, `POST /api/top-pages/refresh` (5 a minute) |
| Fake traffic | `./app views:seed --rows=1000000` |
| Timings per store | `./app cache:bench --stores=memory,database,redis --ops=500` |
| Tests | `tests/feature/top_pages_test.go` |

## Run it locally

Needs Go 1.27, Postgres and Redis or Valkey.

```bash
cp .env.example .env        # then set APP_KEY and DATABASE_URL
go build -o app .
./app migrate
./app views:seed
./app serve
go test ./...
```

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `valkey-cache` |
| Database | Serverless Postgres, same region |
| Cache | Laravel Valkey, same region |
| `CACHE_STORE` | `redis` |
| Deploy command | `./app migrate --force` (Cloud fills it in when you attach the database) |
