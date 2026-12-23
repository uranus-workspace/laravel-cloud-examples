use laravel::model::model;
use laravel::time::Timestamp;

#[model]
pub struct Check {
    pub id: i64,
    pub monitor_id: i64,
    pub status_code: Option<i32>,
    pub duration_ms: i32,
    pub ok: bool,
    pub error: Option<String>,
    pub checked_at: Timestamp,
}
