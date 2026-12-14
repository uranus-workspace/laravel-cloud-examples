import { createApp } from './app.js';
import { createPool } from './db.js';

const pool = createPool();
const app = createApp(pool);
const port = Number(process.env.PORT ?? 3000);

// No host: Node listens on :: and accepts IPv6 and IPv4. Laravel Cloud reaches
// the app over IPv6, so binding to 0.0.0.0 (IPv4 only) leaves it unreachable.
const server = app.listen(port, () => {
  console.log(`listening on port ${port}`);
});

// On a deploy the old release gets SIGTERM after the environment's shutdown
// timeout. Stop accepting connections, let requests in flight finish, then
// close the database pool. Exit anyway if that takes longer than 10 seconds.
process.on('SIGTERM', () => {
  console.log('SIGTERM received, closing the server');
  setTimeout(() => process.exit(1), 10_000).unref();
  server.close(async () => {
    await pool.end();
    console.log('server closed, exiting');
    process.exit(0);
  });
  server.closeIdleConnections();
});
