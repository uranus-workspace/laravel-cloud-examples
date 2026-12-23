# Postgres in production on Laravel Cloud

A Laravel 13 API on Laravel Serverless Postgres, used to test what matters
once real data is in the database: cold starts, indexes, migrations that
lock, and restoring after a mistake.

- `GET /customers/{id}/orders` returns a customer's 10 latest orders.
- `php artisan orders:seed 200000` inserts sample orders in one statement.
- `php artisan db:probe` times a fresh connection and `select 1`.
- The second migration adds an index with `CREATE INDEX CONCURRENTLY` and a
  5 second `lock_timeout`.

The seed command uses Postgres functions, so run it against Postgres, not
SQLite. The test suite runs on SQLite.

## Run it locally

    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan migrate
    php artisan test

## Deploy to Laravel Cloud

1. Create an application from this repository with the root directory set to
   `postgres-production`.
2. Create a Serverless Postgres database in the same region and attach it.
   Cloud adds `php artisan migrate --force` to the deploy commands.
3. Deploy, then run `php artisan orders:seed 200000` from the Commands tab.
