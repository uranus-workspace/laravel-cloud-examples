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

## What I measured

On Laravel Cloud, Serverless Postgres 18 (0.25 to 1 CU) in us-east-2,
200,000 orders:

- Seeding 200,000 rows: 1.0 s.
- Latest orders of one customer: 8.48 ms with a sequential scan, 0.05 ms with
  the index. The concurrent index build took 149 ms.
- An `ALTER TABLE` waiting behind an 8 second read transaction made plain
  reads wait 5.8 s. With `lock_timeout = '2s'` the `ALTER` failed after 2 s
  and the reads went through.
- First connection after more than 60 s idle: 618 to 657 ms. Awake: 30 to
  40 ms.
- Point-in-time restore to 4 s before deleting 49,914 rows: a new cluster in
  about 30 s, and `\copy` put the rows back in 0.26 s.

## Copying rows back from a restored cluster

The command shell has no `DB_*` variables, so read the settings through
Artisan in the same command and never print them:

    eval "$(php artisan tinker --execute '$c = config("database.connections.pgsql"); echo "export PGUSER=".escapeshellarg($c["username"])." PGPASSWORD=".escapeshellarg($c["password"])." PGDATABASE=".escapeshellarg($c["database"])." LIVE=".escapeshellarg($c["host"]);')"
    export PGSSLMODE=require
    psql -h <restored-host> -c "\copy (select * from orders where status = 'paid') to stdout" \
      | psql -h "$LIVE" -c "\copy orders from stdin"
