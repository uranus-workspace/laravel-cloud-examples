use laravel::console::{Console, command};

use crate::jobs::CheckMonitor;
use crate::models::Monitor;

/// Queue one check per monitor, so a slow site never delays the others.
#[command("monitors:check")]
async fn check_monitors(console: &mut Console) -> laravel::Result<()> {
    let monitors = Monitor::query().get().await?;
    let count = monitors.len();

    for monitor in monitors {
        CheckMonitor { monitor }.dispatch().await?;
    }

    console.line(format!("Queued {count} checks."));

    Ok(())
}
