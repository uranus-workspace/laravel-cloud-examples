import type { ConnectionOptions } from "bullmq";

// Laravel Cloud's Valkey resets TLS connections that don't send the server
// name, so it is passed explicitly for rediss:// URLs.
export function redisConnection(): ConnectionOptions {
  const url = new URL(process.env.REDIS_URL ?? "redis://localhost:6379");
  return {
    host: url.hostname,
    port: Number(url.port || 6379),
    username: url.username ? decodeURIComponent(url.username) : undefined,
    password: url.password ? decodeURIComponent(url.password) : undefined,
    tls: url.protocol === "rediss:" ? { servername: url.hostname } : undefined,
  };
}
