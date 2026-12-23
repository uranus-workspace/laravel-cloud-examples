# Laravel Octane with FrankenPHP on Laravel Cloud

A small Laravel 13 API used to compare PHP-FPM and Octane on Laravel Cloud.

- `GET /stats` returns the process id, how many requests this worker has
  served, its memory and the current team (from the `X-Team` header).
- `GET /products` lists 20 rows from Postgres.

Under PHP-FPM `served_by_this_worker` is always 1. Under Octane it grows,
because the worker keeps the application in memory between requests.

## Run it locally

    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan migrate --seed
    php artisan test

## Deploy to Laravel Cloud

1. Create an application from this repository with the root directory set to
   `octane-frankenphp`.
2. Attach a Postgres database in the same region.
3. Add `php artisan db:seed --force` to the deploy commands, after migrate.
4. On the App cluster, turn on "Use Octane as runtime", save and deploy.

## The state leak

`CurrentTeam` is bound with `scoped()`. `TEAM_BINDING` changes that for the
leak test:

| Value | Binding | Leaks under Octane? |
| --- | --- | --- |
| `scoped` (default) | `scoped()` | No |
| `singleton` | `singleton()` | No: Octane gives each request a copy of the app, and the object is first made inside it |
| `warm` | `singleton()`, resolved in `boot()` | Yes: requests without `X-Team` see the previous team |

Measured on Laravel Cloud (flex-512mb, PHP 8.6, Octane with 5 FrankenPHP
workers): `GET /stats` p50 went from 10.1 ms on PHP-FPM to 2.6 ms, and
`GET /products` from 62.1 ms to 8.0 ms, because the worker keeps its Postgres
connection open. Workers restart after about 500 requests.
