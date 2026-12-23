# nestjs-queues

A NestJS API that queues slow work with BullMQ on Valkey, and a worker that runs it as a separate process. Exports are stored in Postgres: `POST /exports` queues one and answers 202, the worker builds it, and `GET /exports/:id` shows its status, attempts and which machine built it.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `nestjs-queues` |
| Build command | `npm run build` (Cloud runs `npm ci` before it) |
| Start command | `node dist/main.js` |
| Deploy command | `npm run migrate` |
| Background process | `node dist/worker.js` |
| Database | Postgres, same region as the app |
| Cache | Valkey, same region as the app (the queue lives there) |

## Run it locally

```bash
npm install
export DATABASE_URL=postgres://localhost/nestjs_queues
export DB_SSL=false
export REDIS_URL=redis://localhost:6379
npm run migrate
npm run build
npm start          # the API on port 3000
npm run worker     # in another terminal
```

Queue an export that fails once and is retried:

```bash
curl -X POST localhost:3000/exports \
  -H "content-type: application/json" \
  -d '{"rows":2000,"failTimes":1}'
```
