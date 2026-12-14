import { createApp } from './app';
import { createDb } from './db';

const sql = createDb();
const app = createApp(sql);

// The pattern from Hono's Bun guide: Bun serves the default export.
export default app;
