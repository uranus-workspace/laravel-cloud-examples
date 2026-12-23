use std::{env, net::SocketAddr, time::Duration};

use sqlx::postgres::PgPoolOptions;
use tokio::signal::unix::{SignalKind, signal};
use tracing_subscriber::EnvFilter;

#[tokio::main]
async fn main() {
    tracing_subscriber::fmt()
        .json()
        .with_env_filter(EnvFilter::try_from_default_env().unwrap_or_else(|_| "info".into()))
        .init();

    let database_url = env::var("DATABASE_URL").expect("DATABASE_URL is not set");
    let pool = PgPoolOptions::new()
        .max_connections(5)
        .acquire_timeout(Duration::from_secs(5))
        .connect_lazy(&database_url)
        .expect("DATABASE_URL is not a valid Postgres URL");

    match env::args().nth(1).as_deref() {
        Some("migrate") => {
            links::MIGRATOR.run(&pool).await.expect("migrations failed");
            tracing::info!("migrations are up to date");
        }
        None | Some("serve") => serve(pool).await,
        Some(other) => {
            eprintln!("unknown command {other}; use serve or migrate");
            std::process::exit(2);
        }
    }
}

async fn serve(pool: sqlx::PgPool) {
    // Cloud's probes reach the app over IPv6, so listen on :: by default.
    let host = env::var("HOST").unwrap_or_else(|_| "::".into());
    let port: u16 = env::var("PORT")
        .ok()
        .and_then(|p| p.parse().ok())
        .unwrap_or(8080);
    let addr = SocketAddr::new(host.parse().expect("HOST is not an IP address"), port);

    let listener = tokio::net::TcpListener::bind(addr)
        .await
        .expect("could not bind");
    tracing::info!(%addr, "listening");
    axum::serve(listener, links::router(pool.clone()))
        .with_graceful_shutdown(shutdown())
        .await
        .expect("server error");
    pool.close().await;
    tracing::info!("stopped");
}

// Cloud sends SIGTERM when it replaces an instance. Tokio's ctrl_c only
// covers SIGINT, so listen for both.
async fn shutdown() {
    let mut term = signal(SignalKind::terminate()).expect("could not listen for SIGTERM");
    tokio::select! {
        _ = term.recv() => {},
        _ = tokio::signal::ctrl_c() => {},
    }
    tracing::info!("shutting down, finishing open requests");
}
