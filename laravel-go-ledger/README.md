# A small ledger on Laravel Go

A double-entry ledger API built with [Laravel Go](https://laravel.com/go/docs) 0.5 and MySQL,
used in the tutorial
[Your first app with Laravel Go: a ledger on Laravel Cloud](https://uranus.com.br/blog/your-first-app-with-laravel-go).

- `ledger/` holds the bookkeeping rules in plain Go: an entry needs two lines, every line is
  in cents, and the lines add up to zero. It imports nothing from Laravel.
- `books/` reads and writes the rows. An entry and its lines are saved in one transaction.
- `POST /api/accounts` opens an account, `GET /api/accounts` lists balances.
- `POST /api/entries` posts an entry. Send an `Idempotency-Key` header and a retry returns
  the first entry instead of writing a second one.
- `./app books:check` lists entries that do not balance. The scheduler runs it every day at 04:00.

## Run locally

```bash
cp .env.example .env            # point DATABASE_URL at a MySQL 8 database
go run . key:generate
go build -o app . && ./app migrate && ./app
```

```bash
curl -X POST localhost:8000/api/accounts -H 'Content-Type: application/json' \
  -d '{"name": "Checking", "kind": "asset", "currency": "USD"}'
```

Tests need MySQL too, because the queries use MySQL functions: `go test ./...`.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `laravel-go-ledger` |
| Build commands | `npm ci && npm run build`, then `go build -o app .` |
| Deploy command | `./app migrate --force` |
| Database | Laravel MySQL, which sets `DATABASE_URL` |
| Scheduler | On, so `books:check` runs every night |
