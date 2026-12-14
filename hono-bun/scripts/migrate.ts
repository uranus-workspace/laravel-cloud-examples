// Applies migrations/*.sql in name order, once each, inside a transaction per file.
// Laravel Cloud runs this as the deploy command, before traffic reaches the new release.
import { readdir } from 'node:fs/promises';
import { createDb } from '../src/db';

const dir = new URL('../migrations/', import.meta.url);
const sql = createDb();

await sql`create table if not exists schema_migrations (name text primary key, applied_at timestamptz not null default now())`;

const files = (await readdir(dir)).filter((f) => f.endsWith('.sql')).sort();
let applied = 0;

await sql.begin(async (tx) => {
  // One deploy at a time: a second migrate waits here until this transaction ends.
  await tx`select pg_advisory_xact_lock(727275)`;
  const done = new Set((await tx`select name from schema_migrations`).map((r: { name: string }) => r.name));

  for (const file of files) {
    if (done.has(file)) continue;
    await tx.unsafe(await Bun.file(new URL(file, dir)).text());
    await tx`insert into schema_migrations (name) values (${file})`;
    applied++;
  }
});

console.log(`${applied} migration(s) applied, ${files.length - applied} already there`);
await sql.close();
