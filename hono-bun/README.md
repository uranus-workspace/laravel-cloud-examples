# hono-bun

A short-link API on Hono and Bun, with Postgres through Bun's built-in SQL client, for Laravel Cloud: create a link, follow it, count the hits. SQL migrations run as the deploy command, and `/up` and `/ready` are the health checks.

The commit history follows the tutorial, including the deploys that failed.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `hono-bun` |
| Start command | `bun src/index.ts` |
| Deploy command | `bun run migrate` |
| Database | Postgres, same region as the app |

`bun.lock` is what makes Laravel Cloud pick Bun instead of Node.

## Run it locally

```bash
bun install
export DATABASE_URL=postgres://localhost/hono_bun
export DB_SSL=false
bun run migrate
bun run start
bun test
```
