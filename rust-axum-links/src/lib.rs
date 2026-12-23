use axum::{
    Json, Router,
    extract::{Path, State},
    http::{StatusCode, header},
    response::{IntoResponse, Response},
    routing::{get, post},
};
use rand::Rng;
use serde::{Deserialize, Serialize};
use serde_json::json;
use sqlx::PgPool;

pub static MIGRATOR: sqlx::migrate::Migrator = sqlx::migrate!();

const ALPHABET: &[u8] = b"abcdefghijkmnpqrstuvwxyz23456789";
const CODE_LEN: usize = 7;

pub fn router(pool: PgPool) -> Router {
    Router::new()
        .route("/up", get(up))
        .route("/links", post(create_link))
        .route("/links/{code}", get(show_link))
        .route("/{code}", get(follow))
        .with_state(pool)
}

#[derive(Deserialize)]
struct NewLink {
    url: String,
}

#[derive(Serialize, sqlx::FromRow)]
struct Link {
    code: String,
    url: String,
    hits: i64,
    created_at: chrono::DateTime<chrono::Utc>,
}

enum AppError {
    Invalid(&'static str),
    NotFound,
    Db(sqlx::Error),
}

impl From<sqlx::Error> for AppError {
    fn from(e: sqlx::Error) -> Self {
        AppError::Db(e)
    }
}

impl IntoResponse for AppError {
    fn into_response(self) -> Response {
        match self {
            AppError::Invalid(msg) => (
                StatusCode::UNPROCESSABLE_ENTITY,
                Json(json!({ "error": msg })),
            )
                .into_response(),
            AppError::NotFound => {
                (StatusCode::NOT_FOUND, Json(json!({ "error": "not found" }))).into_response()
            }
            AppError::Db(e) => {
                tracing::error!(error = %e, "database error");
                (
                    StatusCode::INTERNAL_SERVER_ERROR,
                    Json(json!({ "error": "server error" })),
                )
                    .into_response()
            }
        }
    }
}

// The health check answers without touching the database, so a slow
// database does not get healthy instances taken out of rotation.
async fn up() -> &'static str {
    "ok"
}

async fn create_link(
    State(pool): State<PgPool>,
    Json(input): Json<NewLink>,
) -> Result<(StatusCode, Json<Link>), AppError> {
    let parsed =
        url::Url::parse(&input.url).map_err(|_| AppError::Invalid("url is not a valid URL"))?;
    if !matches!(parsed.scheme(), "http" | "https") {
        return Err(AppError::Invalid("url must start with http or https"));
    }

    // A clash on a random 7-character code is rare; try a few times.
    for _ in 0..5 {
        let code = new_code();
        let row = sqlx::query_as::<_, Link>(
            "INSERT INTO links (code, url) VALUES ($1, $2)
             ON CONFLICT (code) DO NOTHING
             RETURNING code, url, hits, created_at",
        )
        .bind(&code)
        .bind(parsed.as_str())
        .fetch_optional(&pool)
        .await?;
        if let Some(link) = row {
            return Ok((StatusCode::CREATED, Json(link)));
        }
    }
    Err(AppError::Db(sqlx::Error::Protocol(
        "could not find a free code".into(),
    )))
}

async fn show_link(
    State(pool): State<PgPool>,
    Path(code): Path<String>,
) -> Result<Json<Link>, AppError> {
    sqlx::query_as::<_, Link>("SELECT code, url, hits, created_at FROM links WHERE code = $1")
        .bind(code)
        .fetch_optional(&pool)
        .await?
        .map(Json)
        .ok_or(AppError::NotFound)
}

async fn follow(
    State(pool): State<PgPool>,
    Path(code): Path<String>,
) -> Result<Response, AppError> {
    let url: Option<String> =
        sqlx::query_scalar("UPDATE links SET hits = hits + 1 WHERE code = $1 RETURNING url")
            .bind(code)
            .fetch_optional(&pool)
            .await?;
    let url = url.ok_or(AppError::NotFound)?;
    Ok((StatusCode::FOUND, [(header::LOCATION, url)]).into_response())
}

fn new_code() -> String {
    let mut rng = rand::rng();
    (0..CODE_LEN)
        .map(|_| ALPHABET[rng.random_range(0..ALPHABET.len())] as char)
        .collect()
}
