use std::time::Instant;

use laravel::http::client;
use laravel::model::create;
use laravel::prelude::*;
use laravel::queue::{Queueable, job};

use crate::models::{Check, Monitor};

/// Requests one monitor's URL and records what came back.
#[derive(Queueable)]
pub struct CheckMonitor {
    pub monitor: Monitor,
}

#[job(timeout = 30.seconds())]
impl CheckMonitor {
    async fn handle(self) -> laravel::Result<()> {
        let started = Instant::now();
        let result = client::get(&self.monitor.url).timeout(10.seconds()).await;
        let duration_ms = started.elapsed().as_millis() as i32;

        // A failed check is data, not a job failure: retrying would only skew the timing.
        let (status_code, ok, error) = match result {
            Ok(response) => {
                let status = i32::from(response.status().as_u16());
                (Some(status), response.successful(), None)
            }
            Err(error) => (None, false, Some(error.to_string())),
        };

        create!(Check {
            monitor_id: self.monitor.id,
            status_code,
            duration_ms,
            ok,
            error,
            checked_at: laravel::now(),
        })
        .await?;

        Ok(())
    }
}
