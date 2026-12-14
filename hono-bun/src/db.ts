import { SQL } from 'bun';

// Laravel Cloud sets DATABASE_URL when a database is attached.
export function createDb(): SQL {
  if (!process.env.DATABASE_URL) {
    throw new Error('DATABASE_URL is not set');
  }

  return new SQL(process.env.DATABASE_URL, { max: Number(process.env.DB_POOL_MAX ?? 5) });
}
