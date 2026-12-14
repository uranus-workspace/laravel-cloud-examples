import { createApp } from './app';
import { createDb } from './db';

const sql = createDb();
const app = createApp(sql);

// Bun.serve instead of `export default app`, to get a handle on the server.
// No hostname: Bun listens on :: where the host has IPv6, as Laravel Cloud does.
const server = Bun.serve({ port: Number(process.env.PORT ?? 3000), fetch: app.fetch });
console.log(`listening on ${server.url}`);

// On a deploy the old release gets SIGTERM after the environment's shutdown
// timeout. stop() refuses new connections and waits for requests in flight,
// then the pool closes. Exit anyway if that takes longer than 10 seconds.
process.on('SIGTERM', async () => {
  console.log('SIGTERM received, stopping the server');
  setTimeout(() => process.exit(1), 10_000).unref();
  await server.stop();
  await sql.close();
  console.log('server stopped, exiting');
  process.exit(0);
});
