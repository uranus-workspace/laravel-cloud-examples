const { Client } = require("pg");

async function main() {
  const client = new Client({
    connectionString: process.env.DATABASE_URL,
    ssl: process.env.DB_SSL === "false" ? false : { rejectUnauthorized: false },
  });
  await client.connect();
  await client.query(`
    create table if not exists exports (
      id bigserial primary key,
      status text not null default 'queued'
        check (status in ('queued', 'running', 'retrying', 'done', 'failed')),
      rows_requested integer not null check (rows_requested > 0),
      attempts integer not null default 0,
      error text,
      built_by text,
      queued_at timestamptz not null default now(),
      started_at timestamptz,
      finished_at timestamptz
    )
  `);
  await client.end();
  console.log("exports table ready");
}

main();
