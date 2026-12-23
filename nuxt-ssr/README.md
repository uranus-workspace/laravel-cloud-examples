# nuxt-ssr

A small Nuxt 4 app for Laravel Cloud: a page rendered on the server from Postgres, an API to add notes, and a stats endpoint cached for a minute with Nitro's `defineCachedEventHandler`.

When a Redis or Valkey cache is attached, `server/plugins/cache-storage.ts` moves Nitro's cache there, so every replica reads and clears the same copy. Without it, each process keeps its own.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `nuxt-ssr` |
| Build command | `npm run build` (Cloud runs `npm ci` before it) |
| Start command | `node .output/server/index.mjs` (Cloud's default) |
| Deploy command | `npm run migrate` |
| Database | Postgres, same region as the app |
| Cache | Valkey, same region as the app (optional) |
| Variables | `NUXT_ADMIN_TOKEN`, and `NUXT_PUBLIC_BANNER` if you want a banner |

Leave `HOST`, `NITRO_HOST` and `NITRO_PRESET` unset. Without them the server listens on `[::]:3000`, which is what Cloud needs.

Cloud's Valkey only accepts TLS connections that send the server name, so the plugin passes `tls.servername`. With only the `rediss://` URL, ioredis fails with "Connection is closed".

## Run it locally

```bash
npm install
export DATABASE_URL=postgres://localhost/nuxt_ssr
export DB_SSL=false
export NUXT_ADMIN_TOKEN=change-me
npm run migrate
npm run build
npm start
```

Add a note:

```bash
curl -X POST localhost:3000/api/notes \
  -H "authorization: Bearer change-me" \
  -H "content-type: application/json" \
  -d '{"body":"hello"}'
```
