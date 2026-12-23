# Uptime checker in Laravel Rust

A small uptime checker built with [Laravel Rust](https://github.com/laravel/rust) 0.5 and deployed to Laravel Cloud.

- Add a monitor (a name and an `https` URL) on the dashboard at `/`.
- `monitors:check` queues one `CheckMonitor` job per monitor. The scheduler runs it every minute.
- Each job requests the URL with a 10 second timeout and stores the status code, the time it took and any connection error in `checks`.
- The dashboard and `GET /api/monitors` show the last check and the uptime over the last 24 hours.
- `PublicHost` refuses URLs that point at localhost or a private address, because the app requests whatever URL a visitor types.

## Run it locally

You need Rust 1.99+, Node 22+ and Postgres.

```bash
cp .env.example .env          # point DATABASE_URL at your Postgres
cargo run -- key:generate
cargo run -- migrate
npm ci && npm run build
cargo run                     # http://localhost:8000
cargo run -- queue:work       # in a second terminal
cargo run -- schedule:work    # in a third, or run `monitors:check` by hand
```

`cargo test` runs the feature tests. They fake the HTTP client and the queue, so they need Postgres but no network.

## Deploy to Laravel Cloud

Create an application from this repository with the root directory set to `laravel-rust-uptime`, then:

- Cloud detects Laravel Rust and fills in the build (`npm ci`, `npm run build`, `cargo build --release`) and the start command (`/var/www/bin/uptime`). Keep them.
- Attach a Serverless Postgres database in the same region. Cloud then turns on the deploy command `/var/www/bin/uptime migrate --force`.
- Add a managed queue and set `QUEUE_CONNECTION=cloud`.
- Turn on the Scheduler toggle on the App cluster.

The tutorial that goes with this folder walks through each step and what it costs.
