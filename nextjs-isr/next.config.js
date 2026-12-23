import { fileURLToPath } from "node:url";

/** @type {import('next').NextConfig} */
const config = {
  poweredByHeader: false,
};

// Share the page cache between replicas when a Redis or Valkey cache is
// attached. Without one, Next.js keeps it in memory and on local disk.
if (process.env.REDIS_URL) {
  config.cacheHandler = fileURLToPath(new URL("./cache-handler.js", import.meta.url));
  config.cacheMaxMemorySize = 0;
}

export default config;
