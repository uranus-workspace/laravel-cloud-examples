# Rails 8.1 with Solid Queue workers on Laravel Cloud

A Rails 8.1 API with one database. `POST /exports` saves an export and
enqueues `ExportJob`; a Solid Queue worker runs it (a `sleep` stands in for
the slow part) and records which process did the work. `HeartbeatJob` runs
every minute from `config/recurring.yml`.

| Route | What it does |
| --- | --- |
| `POST /exports?seconds=2` | Queue an export, answers 202 |
| `GET /exports/:id` | Status, attempts, seconds in the queue, who ran it |
| `GET /stats` | Exports by status, heartbeats, Solid Queue processes |
| `GET /up` | Health check |

## One database instead of four

`rails new` sets production up with four databases: the app, Solid Cache,
Solid Queue and Solid Cable. Laravel Cloud attaches one, as `DATABASE_URL`.
This app keeps everything in that one:

- Solid Queue's tables are a normal migration
  (`db/migrate/20261223000001_create_solid_queue_tables.rb`, copied from the
  generated `db/queue_schema.rb`), and `config.solid_queue.connects_to` is
  gone from `config/environments/production.rb`.
- The cache is `:memory_store` and Action Cable uses the `async` adapter, so
  Solid Cache and Solid Cable are removed from the Gemfile.

## Run it locally

    bundle install
    bin/rails db:prepare
    bin/rails test
    bin/rails server      # one terminal
    bin/jobs              # another

## Deploy to Laravel Cloud

1. Create an application from this repository with the root directory set to
   `rails-workers`.
2. Attach a Postgres database in the same region.
3. Run the jobs one of two ways: add a background process `bin/jobs` (its own
   process, can move to a worker instance), or set `SOLID_QUEUE_IN_PUMA=1` so
   Puma runs Solid Queue next to the web server.
