# nextjs-isr

A small Next.js 16 app for Laravel Cloud: one page rendered on every request (`/now`), one page regenerated at most once a minute from Postgres (`/prices`), and a route that changes a price and calls `revalidatePath` (`POST /api/prices`).

When a Redis or Valkey cache is attached, `cache-handler.js` keeps the page cache there, so every replica serves the same copy and a revalidation on one replica reaches all of them. Without it, each replica keeps its own copy.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `nextjs-isr` |
| Build command | `npm ci --audit false && npm run build` |
| Start command | `npm start` |
| Deploy command | `npm run migrate` |
| Database | Postgres, same region as the app |
| Cache | Valkey, same region as the app |
| Variables | `ADMIN_TOKEN` |

## Run it locally

```bash
npm install
export DATABASE_URL=postgres://localhost/nextjs_isr
export DB_SSL=false
export ADMIN_TOKEN=change-me
npm run migrate
npm run build
npm start
```

Change a price:

```bash
curl -X POST localhost:3000/api/prices \
  -H "authorization: Bearer change-me" \
  -H "content-type: application/json" \
  -d '{"sku":"mug","price_cents":1500}'
```

Tests: `npm test`. The round-trip test runs only when `REDIS_URL` is set.
