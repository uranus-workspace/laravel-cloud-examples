import logging

from fastapi import Depends, FastAPI, HTTPException, Request
from pydantic import BaseModel, HttpUrl
from sqlalchemy import select, text
from sqlalchemy.orm import Session

from app.db import get_session
from app.models import Bookmark

log = logging.getLogger("uvicorn.error")

app = FastAPI(title="Bookmarks")


class BookmarkIn(BaseModel):
    url: HttpUrl
    title: str


class BookmarkOut(BaseModel):
    id: int
    url: str
    title: str


@app.get("/up")
def up():
    # Liveness: answers as long as the process runs. No database here.
    return {"status": "ok"}


@app.get("/ready")
def ready(session: Session = Depends(get_session)):
    # Readiness: the release only takes traffic once Postgres answers.
    try:
        session.execute(text("select 1"))
    except Exception as exc:
        log.warning("readiness failed: %s", exc)
        raise HTTPException(status_code=503, detail="database unavailable")
    return {"status": "ready"}


@app.get("/whoami")
def whoami(request: Request):
    # Shows what the app sees behind Cloud's proxy. With --proxy-headers the
    # scheme is https and client is the visitor, not the proxy.
    return {"scheme": request.url.scheme, "client": request.client.host if request.client else None}


@app.get("/bookmarks", response_model=list[BookmarkOut])
def list_bookmarks(session: Session = Depends(get_session)):
    return session.scalars(select(Bookmark).order_by(Bookmark.id.desc()).limit(50)).all()


@app.post("/bookmarks", response_model=BookmarkOut, status_code=201)
def create_bookmark(data: BookmarkIn, session: Session = Depends(get_session)):
    bookmark = Bookmark(url=str(data.url), title=data.title)
    session.add(bookmark)
    session.commit()
    return bookmark
