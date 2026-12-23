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
      // Fail fast while disconnected, so a request falls back to the
      // database instead of waiting on the cache.
      enableOfflineQueue: false,
      maxRetriesPerRequest: 1,
      connectTimeout: 2000,
    }),
  );
});
