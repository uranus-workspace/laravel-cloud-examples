import pg from "pg";

const client = new pg.Client({
  connectionString: process.env.DATABASE_URL,
  ssl: process.env.DB_SSL === "false" ? false : { rejectUnauthorized: false },
});

await client.connect();
await client.query(`
  create table if not exists tasks (
    id bigserial primary key,
    title text not null check (length(title) between 1 and 120),
    done boolean not null default false,
    created_at timestamptz not null default now()
  )
`);
await client.end();
console.log("tasks table ready");
