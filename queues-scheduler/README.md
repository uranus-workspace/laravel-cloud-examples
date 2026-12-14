# queues-scheduler

A small Laravel 13 app that checks websites in the background. Adding a site queues a job that requests the URL and records the status code, the response time and how long the job waited in the queue. The scheduler queues a check for every site each hour and deletes checks older than a week each day.

On Laravel Cloud the jobs run on a managed queue (Flex, scales to zero) and the scheduler runs on the app instance.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `queues-scheduler` |
| Database | any; the example uses Postgres |
| Managed queue | one standard queue, Flex, 256 MiB, 0 to 3 workers |
| Scheduler | on, on the app instance only |
| Deploy command | `php artisan migrate --force` |

Managed queues need Laravel 13.19.0 or newer and `aws/aws-sdk-php`. Cloud sets `QUEUE_CONNECTION=cloud` when the queue is deployed.

## How the job stays safe to run twice

Managed queues deliver at least once. `CheckSite` gets a check id (a ULID) when it is dispatched, and the job writes to that row with `firstOrNew`, so a redelivered job finds the finished row and returns.

## Run it locally

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan serve
php artisan queue:work      # in a second terminal
php artisan schedule:work   # in a third, to run the schedule
```

Locally the queue uses the `database` driver.
