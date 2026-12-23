# tanstack-start

A small TanStack Start app for Laravel Cloud: a task list rendered on the server from Postgres, with server functions to add and tick off tasks. Built with Vite and Nitro, so the build writes a Node server to `.output`.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `tanstack-start` |
| Build command | `npm run build` (Cloud runs `npm ci` before it) |
| Start command | `node .output/server/index.mjs` |
| Deploy command | `npm run migrate` |
| Database | Postgres, same region as the app |

Leave `HOST` unset, so the server listens on every interface, IPv6 included.

## Run it locally

```bash
npm install
export DATABASE_URL=postgres://localhost/tanstack
export DB_SSL=false
npm run migrate
npm run build
npm start
```

`npm run dev` starts Vite with hot reload on port 3000.
