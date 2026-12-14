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
    // not use TLS unless asked. The server certificate is issued for the
    // provider's own host name, not the *.pg.laravel.cloud name in DATABASE_URL,
    // so a hostname check fails. This encrypts without that check, which is what
    // libpq's sslmode=require does. DB_SSL=false is for a local database.
    ssl: process.env.DB_SSL === 'false' ? false : { rejectUnauthorized: false },
  });
}
