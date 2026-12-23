# Inertia and Vue with server rendering on Laravel Cloud

The Laravel Vue starter kit (Laravel 13, Inertia 3, Vue 3) with one public
page, `/events`, rendered on the server with Inertia SSR.

- `events` table: title, city, the city's time zone and the start in UTC.
- `EventSeeder`: three events, safe to run on every deploy.
- The controller formats each start in the event's own time zone, in PHP, so
  the server render and the browser show the same text.

`/events?runtime=1` formats the dates with `toLocaleString()` instead. Node
renders them in UTC and English, the browser in the visitor's time zone and
language, and Vue reports "Hydration completed but contains mismatches."

## Run it locally

    composer install
    npm install
    cp .env.example .env
    php artisan key:generate
    php artisan migrate --seed
    npm run build:ssr
    php artisan inertia:start-ssr

## Deploy to Laravel Cloud

1. Create an application from this repository with the root directory set to
   `inertia-vue`.
2. Change the last build line to `npm run build:ssr`.
3. Attach a Postgres database in the same region and add
   `php artisan db:seed --class=EventSeeder --force` after the migrate line.
4. Turn on "Use Inertia SSR" on the App cluster and deploy.
