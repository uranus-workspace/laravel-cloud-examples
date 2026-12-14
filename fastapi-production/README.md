# fastapi-production

A small bookmarks API in FastAPI, SQLAlchemy and Alembic, set up to run on Laravel Cloud.

## Run it locally

```bash
uv sync
export DATABASE_URL=postgresql://postgres:postgres@127.0.0.1:5432/bookmarks
uv run alembic upgrade head
uv run uvicorn app.main:app --reload
```

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `fastapi-production` |
| Start command | `uvicorn 'app.main:app' --host :: --port $PORT --no-access-log --timeout-keep-alive 75 --timeout-graceful-shutdown 20` |
| Deploy command | `alembic upgrade head` |
| Startup and readiness check | `/ready` |
| Liveness check | `/up` |

Attach a Postgres database in the same region as the environment. Cloud sets `DATABASE_URL`; `app/db.py` switches its driver to psycopg 3.

## Routes

- `GET /up` answers while the process runs.
- `GET /ready` answers 200 only when Postgres does.
- `GET /whoami` shows the scheme and client address the app sees behind Cloud's proxy (https and the visitor's address with the default start command).
- `GET /bookmarks`, `POST /bookmarks` with `{"url": "...", "title": "..."}`.
