# zero-downtime-migrations

A small Laravel 13 app for testing schema changes during a Laravel Cloud deploy. A background process, `orders:simulate`, writes and reads an order four times a second and records, every five seconds, how many succeeded and which release ran them. During a deploy the old release keeps running next to the new one, so a migration that breaks the old code shows up as errors from the old release.

The commit history is the tutorial: a column rename done in one deploy, then the same kind of change done in steps.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `zero-downtime-migrations` |
| Database | Postgres |
| Deploy command | `php artisan migrate --force` |
| Background process | `php artisan orders:simulate` on the App instance |

`GET /` returns the latest orders and the totals per release as JSON.

## The history

| Commit | Change | Errors during the deploy |
| --- | --- | --- |
| Rename `customer_name` to `customer` in one deploy | rename and new code together | 163, all from the old release |
| Add `amount_cents` next to `total_cents` and write both | expand | 0 |
| Backfill `amount_cents` and switch reads and writes to it | migrate | 0 |
| Drop `total_cents` once no release uses it | contract | 0 |

## Run it locally

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan orders:simulate
```
