# inertia-react

The Laravel React starter kit (Laravel 13, Inertia 3, React 19) with one page added: a public changelog at `/changelog`, read from the database and rendered on the server by Inertia SSR.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `inertia-react` |
| Build command | the default, with `npm run build` changed to `npm run build:ssr` |
| Deploy command | `php artisan migrate --force` and `php artisan db:seed --class=ReleaseSeeder --force` |
| App cluster | "Use Inertia SSR" on |
| Database | Postgres or MySQL, same region as the app |

## Run it locally

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan db:seed --class=ReleaseSeeder
npm run build:ssr
php artisan inertia:start-ssr   # in one terminal
php artisan serve               # in another
```

Open `http://localhost:8000/changelog` and view the page source: with the SSR server running, the releases are in the HTML. Stop it and they are not, but the page still works, because the browser renders it.

## Tests

```bash
php artisan test
```
