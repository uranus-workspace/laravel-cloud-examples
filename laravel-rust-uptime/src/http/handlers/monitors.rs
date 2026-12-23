use laravel::inertia::{self, Page, props};
use laravel::model::create;
use laravel::prelude::*;
use serde::Serialize;

use crate::models::{Check, Monitor};
use crate::rules::PublicHost;

#[laravel::input]
#[validate(anyone)]
pub struct StoreMonitor {
    #[validate(required, max_length(100))]
    name: String,
    #[validate(required, max_length(2048), url("https"), PublicHost)]
    url: String,
}

/// A monitor with what its recent checks say about it.
#[derive(Serialize)]
pub struct MonitorSummary {
    #[serde(flatten)]
    monitor: Monitor,
    last_check: Option<Check>,
    checks_last_day: usize,
    uptime_last_day: Option<f64>,
}

pub async fn index() -> laravel::Result<Page> {
    Ok(inertia::render("Monitors", props! { monitors => summaries().await? }))
}

pub async fn store(Valid(form): Valid<StoreMonitor>) -> laravel::Result<Redirect> {
    create!(Monitor {
        name: form.name,
        url: form.url
    })
    .await?;

    Ok(Redirect::back())
}

pub async fn api_index() -> laravel::Result<Json<Vec<MonitorSummary>>> {
    Ok(Json(summaries().await?))
}

async fn summaries() -> laravel::Result<Vec<MonitorSummary>> {
    let since = (laravel::now() - 24.hours()).timestamp();
    let monitors = Monitor::query().order_by(Monitor::id.asc()).get().await?;
    let mut summaries = Vec::with_capacity(monitors.len());

    for monitor in monitors {
        let checks = Check::query()
            .filter(Check::monitor_id.eq(monitor.id) & Check::checked_at.ge(since))
            .order_by(Check::checked_at.desc())
            .get()
            .await?;

        let up = checks.iter().filter(|check| check.ok).count();
        let uptime_last_day = (!checks.is_empty()).then(|| up as f64 * 100.0 / checks.len() as f64);

        summaries.push(MonitorSummary {
            checks_last_day: checks.len(),
            last_check: checks.into_iter().next(),
            uptime_last_day,
            monitor,
        });
    }

    Ok(summaries)
}
