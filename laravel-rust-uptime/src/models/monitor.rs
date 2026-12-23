use laravel::model::model;
use laravel::time::Timestamp;

#[model]
pub struct Monitor {
    pub id: i64,
    pub name: String,
    pub url: String,
    pub created_at: Timestamp,
    pub updated_at: Timestamp,
}
