import pg from "pg";

let pool: pg.Pool | undefined;

// Laravel Cloud's Postgres only takes TLS, and its certificate names the
// provider's host, not the one in DATABASE_URL, so the name check can't pass.
export function db() {
  pool ??= new pg.Pool({
    connectionString: process.env.DATABASE_URL,
    ssl: process.env.DB_SSL === "false" ? false : { rejectUnauthorized: false },
    max: 5,
  });
  return pool;
}
