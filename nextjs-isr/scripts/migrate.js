import { db } from "../lib/db.js";

const pool = db();

await pool.query(`
  create table if not exists products (
    sku text primary key,
    name text not null,
    price_cents integer not null check (price_cents >= 0)
  )
`);

await pool.query(`
  insert into products (sku, name, price_cents) values
    ('mug', 'Coffee mug', 1200),
    ('tee', 'T-shirt', 2500),
    ('cap', 'Cap', 1800)
  on conflict (sku) do nothing
`);

console.log("products table ready");
await pool.end();
