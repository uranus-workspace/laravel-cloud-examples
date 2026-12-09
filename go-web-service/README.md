# Go web service on Laravel Cloud

A small notes API in Go with Postgres, used in the tutorial
[Deploying a Go web service to Laravel Cloud](https://uranus.com.br/blog/deploying-go-service-laravel-cloud).

- `./app` serves HTTP on `$PORT`, listening on IPv4 and IPv6.
- `./app migrate` applies the SQL files in `migrations/` once each.
- `GET /healthz` is the liveness check (process only), `GET /readyz` the readiness check (database ping).
- `GET /notes` and `POST /notes` with `{"body": "..."}`.
- On `SIGTERM` it stops taking requests and drains for `SHUTDOWN_TIMEOUT` (default `25s`).

## Run locally

```bash
export DATABASE_URL='postgres://postgres@127.0.0.1:5432/postgres?sslmode=disable'
go build -o app . && ./app migrate && PORT=8000 ./app
curl -6 http://[::1]:8000/healthz
```

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `go-web-service` |
| Build command | `CGO_ENABLED=0 go build -trimpath -ldflags="-s -w" -o app .` |
| Deploy command | `./app migrate` |
| Start command | `./app` |
| Readiness check | `/readyz` |
| Liveness check | `/healthz` |
| Database | Laravel Serverless Postgres, which sets `DATABASE_URL` |
