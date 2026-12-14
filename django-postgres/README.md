# django-postgres

A small Django and Postgres app (a list of links with the admin) set up to run on Laravel Cloud.

The first commit of this folder is `startproject` settings as generated. The second reads everything production needs from the environment Cloud provides.

## Run it locally

```bash
uv sync
export DEBUG=true
uv run python manage.py migrate
uv run python manage.py createsuperuser
uv run python manage.py runserver
```

Without `DATABASE_URL` it uses SQLite.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `django-postgres` |
| Build command | `python manage.py collectstatic --noinput` |
| Deploy command | `python manage.py migrate` |
| Start command | Cloud's Gunicorn command, unchanged |
| Startup and readiness check | `/ready` |
| Liveness check | `/up` |
| HSTS | on, in the environment's network settings |

Attach a Postgres database in the same region as the environment. Cloud sets `DATABASE_URL`, `SECRET_KEY`, `DEBUG`, `ALLOWED_HOSTS`, `CSRF_TRUSTED_ORIGINS`, `STATIC_ROOT` and `STATIC_URL`; `config/settings.py` reads them.

## Routes

- `/` lists the links.
- `/admin/` adds them.
- `/up` answers while the process runs, `/ready` only when Postgres does. Both run in a middleware ahead of the host check, because health checks arrive with the pod's IP as the Host header.
