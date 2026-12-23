use axum::{
    body::Body,
    http::{Request, StatusCode, header},
};
use http_body_util::BodyExt;
use serde_json::{Value, json};
use sqlx::PgPool;
use tower::ServiceExt;

async fn send(pool: &PgPool, req: Request<Body>) -> (StatusCode, Option<String>, Value) {
    let res = links::router(pool.clone()).oneshot(req).await.unwrap();
    let status = res.status();
    let location = res
        .headers()
        .get(header::LOCATION)
        .map(|v| v.to_str().unwrap().to_owned());
    let bytes = res.into_body().collect().await.unwrap().to_bytes();
    let body = serde_json::from_slice(&bytes).unwrap_or(Value::Null);
    (status, location, body)
}

fn post(url: &str) -> Request<Body> {
    Request::post("/links")
        .header(header::CONTENT_TYPE, "application/json")
        .body(Body::from(json!({ "url": url }).to_string()))
        .unwrap()
}

#[sqlx::test(migrator = "links::MIGRATOR")]
async fn a_link_redirects_and_counts_hits(pool: PgPool) {
    let (status, _, link) = send(&pool, post("https://laravel.com/cloud")).await;
    assert_eq!(status, StatusCode::CREATED);
    let code = link["code"].as_str().unwrap().to_owned();
    assert_eq!(code.len(), 7);

    for _ in 0..2 {
        let (status, location, _) = send(
            &pool,
            Request::get(format!("/{code}"))
                .body(Body::empty())
                .unwrap(),
        )
        .await;
        assert_eq!(status, StatusCode::FOUND);
        assert_eq!(location.as_deref(), Some("https://laravel.com/cloud"));
    }

    let (_, _, stats) = send(
        &pool,
        Request::get(format!("/links/{code}"))
            .body(Body::empty())
            .unwrap(),
    )
    .await;
    assert_eq!(stats["hits"], 2);
}

#[sqlx::test(migrator = "links::MIGRATOR")]
async fn only_web_urls_are_accepted(pool: PgPool) {
    for bad in ["not a url", "javascript:alert(1)", "ftp://example.com"] {
        let (status, _, _) = send(&pool, post(bad)).await;
        assert_eq!(status, StatusCode::UNPROCESSABLE_ENTITY, "{bad}");
    }
}

#[sqlx::test(migrator = "links::MIGRATOR")]
async fn an_unknown_code_is_not_found(pool: PgPool) {
    let (status, _, _) = send(&pool, Request::get("/nothere").body(Body::empty()).unwrap()).await;
    assert_eq!(status, StatusCode::NOT_FOUND);
}
