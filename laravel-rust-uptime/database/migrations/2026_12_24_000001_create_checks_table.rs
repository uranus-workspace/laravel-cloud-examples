use laravel::db::Transaction;

pub async fn migrate(tx: &mut Transaction<'_>) -> laravel::Result<()> {
    tx.schema()
        .create("checks", |table| {
            table.id();
            table.foreign_id("monitor_id").constrained().cascade_on_delete();
            table.integer("status_code").nullable();
            table.integer("duration_ms");
            table.boolean("ok");
            table.string("error").nullable();
            table.timestamp("checked_at");
            table.index(["monitor_id", "checked_at"]);
        })
        .await
}
