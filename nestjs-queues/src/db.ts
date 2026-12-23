import { Injectable, OnApplicationShutdown } from "@nestjs/common";
import { Pool } from "pg";

// Laravel Cloud's Postgres only takes TLS, and its certificate names the
// provider's host, not the one in DATABASE_URL, so the name check can't pass.
@Injectable()
export class Db implements OnApplicationShutdown {
  readonly pool = new Pool({
    connectionString: process.env.DATABASE_URL,
    ssl: process.env.DB_SSL === "false" ? false : { rejectUnauthorized: false },
    max: 5,
  });

  // Not onModuleDestroy: the queue worker finishes its running jobs in that
  // phase, and they still need the pool. This runs after it.
  onApplicationShutdown() {
    return this.pool.end();
  }
}
