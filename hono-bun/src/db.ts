import { SQL } from 'bun';

// Laravel Cloud sets DATABASE_URL when a database is attached.
export function createDb(): SQL {
  if (!process.env.DATABASE_URL) {
    throw new Error('DATABASE_URL is not set');
  }

  return new SQL(process.env.DATABASE_URL, {
    max: Number(process.env.DB_POOL_MAX ?? 5),
    // Laravel Cloud Postgres only accepts TLS connections, and Bun's SQL client
    // does not use TLS unless asked. DB_SSL=false is for a local database.
    tls: process.env.DB_SSL !== 'false',
  });
}
