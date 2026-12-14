// Applies migrations/*.sql in name order, once each, inside a transaction per file.
// Laravel Cloud runs this as the deploy command, before traffic reaches the new release.
import { readdir, readFile } from 'node:fs/promises';
import { createPool } from '../src/db.js';

const dir = new URL('../migrations/', import.meta.url);
const pool = createPool();
const client = await pool.connect();

try {
  await client.query('create table if not exists schema_migrations (name text primary key, applied_at timestamptz not null default now())');
  // One deploy at a time: a second migrate waits here instead of racing the first.
  await client.query('select pg_advisory_lock(727274)');

  const { rows } = await client.query('select name from schema_migrations');
  const applied = new Set(rows.map((row) => row.name));
  const files = (await readdir(dir)).filter((file) => file.endsWith('.sql')).sort();

  for (const file of files) {
    if (applied.has(file)) continue;
    const sql = await readFile(new URL(file, dir), 'utf8');
    await client.query('begin');
    try {
      await client.query(sql);
      await client.query('insert into schema_migrations (name) values ($1)', [file]);
      await client.query('commit');
      console.log(`migrated ${file}`);
    } catch (error) {
      await client.query('rollback');
      throw error;
    }
  }

  console.log(`${files.length - applied.size} migration(s) applied, ${applied.size} already there`);
} finally {
  client.release();
  await pool.end();
}
