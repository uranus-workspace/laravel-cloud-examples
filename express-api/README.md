# express-api

A small Express 5 API on Postgres (`pg`), for Laravel Cloud: a tasks resource, SQL migrations run by the deploy command, `/up` and `/ready` health checks, and a graceful shutdown on SIGTERM.

The commit history follows the tutorial. The history keeps the three failed deploys: no TLS to Postgres, a TLS hostname check that cannot pass, and a listener on `0.0.0.0`, which Laravel Cloud cannot reach.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `express-api` |
| Start command | `npm start` |
| Deploy command | `npm run migrate` |
| Database | Postgres, same region as the app |

## Run it locally

```bash
npm install
export DATABASE_URL=postgres://localhost/express_api
export DB_SSL=false
npm run migrate
npm start
npm test
```
