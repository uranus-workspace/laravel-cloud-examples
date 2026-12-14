import pg from 'pg';

// Laravel Cloud sets DATABASE_URL when a database is attached.
export function createPool() {
  if (!process.env.DATABASE_URL) {
    throw new Error('DATABASE_URL is not set');
  }

  return new pg.Pool({
    connectionString: process.env.DATABASE_URL,
    max: Number(process.env.DB_POOL_MAX ?? 5),
    idleTimeoutMillis: 30_000,
    // Laravel Cloud Postgres only accepts TLS connections, and node-postgres does
    // not use TLS unless asked. DB_SSL=false is for a local database without it.
    ssl: process.env.DB_SSL === 'false' ? false : { rejectUnauthorized: true },
  });
}
