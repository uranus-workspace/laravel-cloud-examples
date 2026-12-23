## Laravel Cloud

This app runs on Laravel Cloud. Write code that works there:

- The filesystem is ephemeral and local to each replica. Never write uploads, exports or caches to `storage/` expecting them to stay; use the attached bucket disk.
- Migrations run in the deploy command while the previous release still serves traffic for about 30 seconds. A migration must not break the code that is live now: add a column, deploy, switch the code, deploy, then drop the old column. Never rename or drop a column in the same deploy as the code that stops using it.
- The app scales to zero after 5 minutes without requests. Long work goes on the managed queue (`QUEUE_CONNECTION=cloud`), never in a background process on the app instance, which sleeps with it.
- Jobs on the managed queue are delivered at least once. Make every job safe to run twice.
- Scheduled tasks wake the app. Do not schedule anything more often than every 10 minutes.
- Composer runs with `--no-dev` in the build. Code outside tests must not reference dev packages such as `laravel/boost`, `laravel/pail` or Faker.
- Configuration comes from environment variables Cloud injects (`DB_*`, `REDIS_URL`, `AWS_*`). Do not hardcode hosts or credentials, and do not commit `.env`.
