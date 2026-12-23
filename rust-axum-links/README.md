# Short links with Rust and Axum on Laravel Cloud

A small link shortener: Axum 0.8, sqlx with Postgres, embedded migrations, a
`migrate` command for the deploy step and a clean stop on SIGTERM. Used in the
tutorial [Running a Rust Axum API on Laravel Cloud](https://uranus.com.br/blog/rust-axum-api-on-laravel-cloud).

| Route | What it does |
| --- | --- |
| `POST /links` | `{"url": "https://..."}` returns a 7-character code (201) |
| `GET /{code}` | Redirects (302) and counts the hit |
| `GET /links/{code}` | The link and its hit count |
| `GET /up` | Health check, does not touch the database |

## Run it locally

```bash
export DATABASE_URL=postgres://links:links@localhost/links
cargo run -- migrate
HOST=127.0.0.1 PORT=8080 cargo run
cargo test   # uses DATABASE_URL to create throwaway test databases
```

`HOST` defaults to `::`, which is what Laravel Cloud needs. Some laptops and
containers have IPv6 turned off; set `HOST=127.0.0.1` there.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `rust-axum-links` |
| Build command | default (`cargo build --release`) |
| Deploy command | `links migrate` |
| Start command | `links` |
| Database | Serverless Postgres in the same region |
