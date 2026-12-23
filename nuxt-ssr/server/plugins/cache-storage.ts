import redisDriver from "unstorage/drivers/redis";

// Nitro keeps cached handlers in memory, one copy per process. With Valkey
// attached, every replica reads and clears the same copy.
export default defineNitroPlugin(() => {
  const url = process.env.REDIS_URL;
  if (!url) return;

  const { protocol, hostname } = new URL(url);

  useStorage().mount(
    "cache",
    redisDriver({
      url,
      base: "nuxt",
      // Laravel Cloud's Valkey resets TLS connections that name no server.
      tls: protocol === "rediss:" ? { servername: hostname } : undefined,
      // The client connects on first use, so the first request queues behind
      // the handshake. If Valkey is down, give up after 500 ms and let the
      // request go to the database.
      commandTimeout: 500,
      maxRetriesPerRequest: 1,
      connectTimeout: 2000,
    }),
  );
});
