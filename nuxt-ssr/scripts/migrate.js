import pg from "pg";

const ssl = process.env.DB_SSL === "false" ? false : { rejectUnauthorized: false };
const client = new pg.Client({ connectionString: process.env.DATABASE_URL, ssl });

await client.connect();
await client.query(`
  create table if not exists notes (
    id bigserial primary key,
    body text not null check (length(body) between 1 and 280),
    created_at timestamptz not null default now()
  )
`);
console.log("notes table ready");
await client.end();
