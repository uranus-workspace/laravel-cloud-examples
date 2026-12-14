# failed-deploys

A small Laravel 13 orders API used to break a Laravel Cloud deploy on purpose, three times, at three different stages, and to find each cause by asking a coding agent connected to the Laravel Cloud MCP server.

Each failure is its own commit in the history of this folder:

1. Build: a package added to `composer.json` without updating `composer.lock`.
2. Deploy commands: a migration that adds a `NOT NULL` column to a table that already has rows.
3. Startup: a service provider that refuses to boot without a `PAYMENTS_KEY` variable.

The current code has all three fixed. Deploy it on Laravel Cloud with this folder as the root directory and a Postgres or MySQL database attached, then run `php artisan db:seed --force` once.
