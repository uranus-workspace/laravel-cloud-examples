import pg from "pg";

// Laravel Cloud's Postgres only accepts TLS, and its certificate names the
// provider's host rather than the one in DATABASE_URL, so the hostname check
// cannot pass. DB_SSL=false turns TLS off for a local database.
const ssl = process.env.DB_SSL === "false" ? false : { rejectUnauthorized: false };

let pool: pg.Pool | undefined;

export function db() {
  pool ??= new pg.Pool({ connectionString: process.env.DATABASE_URL, ssl, max: 5 });
  return pool;
}
