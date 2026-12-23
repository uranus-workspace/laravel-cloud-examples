# Symfony Messenger on Laravel Cloud managed queues

Symfony 7.4 LTS with Doctrine and Messenger. `POST /reports` saves a report
and dispatches a `GenerateReport` message; a worker builds it (a two second
`sleep` stands in for the slow part) and records which host handled it.

Messages go to the `cloud` transport from `laravel/symfony-on-cloud`, which
points at the environment's Laravel Cloud managed queue. In `dev` the same
transport is `sync://`, so everything runs inline; in `test` it is
`in-memory://`.

| Route | What it does |
| --- | --- |
| `GET /` | App env, request scheme and client IP as Symfony sees them |
| `GET /up` | Health check |
| `POST /reports?seconds=2&fail=0` | Queue a report, answers 202. `fail` makes that many attempts throw |
| `GET /reports/{id}` | Status, attempts, seconds in the queue, worker host |

The migration uses Doctrine's Schema API instead of SQL, so it runs on SQLite
locally and on Postgres in Laravel Cloud.

## Run it locally

    composer install
    echo 'DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"' > .env.local
    php bin/console doctrine:migrations:migrate -n
    php -S 127.0.0.1:8000 -t public
    php bin/phpunit

## Deploy to Laravel Cloud

1. Create an application from this repository with the root directory set to
   `symfony-messenger`.
2. Keep the build command Cloud fills in. `asset-map:compile` is commented out
   because the app does not use AssetMapper.
3. Attach a Postgres database in the same region. The deploy command
   `php bin/console doctrine:migrations:migrate --no-interaction` creates the table.
4. Add a managed queue and deploy. Cloud sets `APP_SECRET`, and the app runs
   in the `prod` environment.
