use app::jobs::CheckMonitor;
use app::models::{Check, Monitor};
use laravel::http::client;
use laravel::model::create;
use laravel::queue;
use laravel::testing::prelude::*;

async fn monitor(url: &str) -> laravel::Result<Monitor> {
    create!(Monitor { name: "Example", url }).await
}

#[laravel::test]
async fn the_dashboard_lists_monitors(app: Application) -> laravel::Result<()> {
    monitor("https://example.com").await?;

    app.get("/").await.assert_ok();
    app.get("/api/monitors")
        .await
        .assert_ok()
        .assert_json_path("0.url", "https://example.com");

    Ok(())
}

#[laravel::test]
async fn a_monitor_needs_an_https_url(app: Application) -> laravel::Result<()> {
    app.post("/monitors")
        .form([("name", "Plain"), ("url", "http://example.com")])
        .await
        .assert_invalid(&["url"]);

    for internal in [
        "https://127.0.0.1",
        "https://169.254.169.254/latest",
        "https://[::1]",
        "https://localhost:8000",
    ] {
        app.post("/monitors")
            .form([("name", "Internal"), ("url", internal)])
            .await
            .assert_invalid(&["url"]);
    }

    app.post("/monitors")
        .form([("name", "Secure"), ("url", "https://example.com")])
        .await
        .assert_redirect();

    assert_eq!(Monitor::query().count().await?, 1);

    Ok(())
}

#[laravel::test]
async fn the_command_queues_one_check_per_monitor(app: Application) -> laravel::Result<()> {
    let queue = queue::fake();
    monitor("https://one.example").await?;
    monitor("https://two.example").await?;

    app.command("monitors:check")
        .await
        .assert_successful()
        .assert_output_contains("Queued 2 checks.");

    queue.assert_pushed_times::<CheckMonitor>(2);

    Ok(())
}

#[laravel::test]
async fn a_check_records_the_status(app: Application) -> laravel::Result<()> {
    let _http = client::fake().with("up.example/*", 200).with("down.example/*", 503);
    let up = monitor("https://up.example/health").await?;
    let down = monitor("https://down.example/health").await?;

    app.job(CheckMonitor { monitor: up.clone() }).await.assert_succeeded();
    app.job(CheckMonitor { monitor: down.clone() }).await.assert_succeeded();

    let up_check = Check::query()
        .filter(Check::monitor_id.eq(up.id))
        .first_or_fail()
        .await?;
    assert!(up_check.ok);
    assert_eq!(up_check.status_code, Some(200));

    let down_check = Check::query()
        .filter(Check::monitor_id.eq(down.id))
        .first_or_fail()
        .await?;
    assert!(!down_check.ok);
    assert_eq!(down_check.status_code, Some(503));

    Ok(())
}

#[laravel::test]
async fn an_unreachable_site_is_a_failed_check_not_a_failed_job(app: Application) -> laravel::Result<()> {
    let _http = client::fake().with("gone.example/*", client::failed_connection());
    let gone = monitor("https://gone.example").await?;

    app.job(CheckMonitor { monitor: gone.clone() }).await.assert_succeeded();

    let check = Check::query()
        .filter(Check::monitor_id.eq(gone.id))
        .first_or_fail()
        .await?;
    assert!(!check.ok);
    assert_eq!(check.status_code, None);
    assert!(check.error.is_some());

    Ok(())
}
