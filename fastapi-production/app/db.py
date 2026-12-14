import os

from sqlalchemy import create_engine
from sqlalchemy.engine import make_url
from sqlalchemy.orm import DeclarativeBase, sessionmaker

# Laravel Cloud injects DATABASE_URL as postgresql://... ; SQLAlchemy needs to
# be told which driver to use, here psycopg 3.
url = make_url(os.environ.get("DATABASE_URL", "postgresql://postgres@127.0.0.1/fastapi"))
url = url.set(drivername="postgresql+psycopg")

engine = create_engine(
    url,
    # Serverless Postgres scales to zero and drops idle connections.
    # pre_ping replaces a dead pooled connection instead of failing the request.
    pool_pre_ping=True,
    pool_size=5,
    max_overflow=5,
)

SessionLocal = sessionmaker(bind=engine, expire_on_commit=False)


class Base(DeclarativeBase):
    pass


def get_session():
    with SessionLocal() as session:
        yield session
