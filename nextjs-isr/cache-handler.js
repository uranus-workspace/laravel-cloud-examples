import { readFileSync } from "node:fs";
import { join } from "node:path";
import { createClient } from "redis";

// One cache for every replica. Without this file each replica keeps its own
// copy of /prices, and revalidatePath only clears the copy on the replica
// that received the request.

const TTL_SECONDS = 24 * 60 * 60;
// The cache outlives a deploy. A page saved by the previous build points at
// that build's JavaScript files, which the new release no longer serves, so
// every build gets its own keys.
const BUILD_ID = (() => {
  try {
    return readFileSync(join(process.cwd(), ".next", "BUILD_ID"), "utf8").trim();
  } catch {
    return "dev";
  }
})();
const PREFIX = `next:${BUILD_ID}:`;

let client;
let ready;

// The first request after a start would otherwise miss while the TLS
// connection is still opening. Wait for it, but never more than a second.
async function connected() {
  redis();
  await Promise.race([ready, new Promise((r) => setTimeout(r, 1000))]);
  return client;
}

function redis() {
  if (!client) {
    const url = new URL(process.env.REDIS_URL);
    client = createClient({
      url: url.href,
      // Fail at once while disconnected instead of queueing, so a page
      // never waits on a cache that is down.
      disableOfflineQueue: true,
      socket: {
        connectTimeout: 2000,
        reconnectStrategy: (n) => Math.min(n * 100, 2000),
        // Laravel Cloud's Valkey resets a TLS connection that names no
        // server, and the client does not send the name on its own.
        ...(url.protocol === "rediss:" && { tls: true, servername: url.hostname }),
      },
    });
    client.on("error", (err) => console.error("cache: redis error", err.message));
    ready = client.connect().catch(() => {});
  }
  return client;
}

// Entries hold Buffers (rscData) and Maps (segmentData). JSON.stringify
// would turn the first into an object and the second into {}.
function replacer(key, value) {
  const raw = this[key];
  if (Buffer.isBuffer(raw)) return { $buf: raw.toString("base64") };
  if (raw instanceof Map) return { $map: [...raw] };
  return value;
}

function reviver(_key, value) {
  if (value && typeof value === "object") {
    if ("$buf" in value) return Buffer.from(value.$buf, "base64");
    if ("$map" in value) return new Map(value.$map);
  }
  return value;
}

function tagsOf(data, ctx) {
  const fromHeader = data?.headers?.["x-next-cache-tags"];
  const tags = [...(ctx?.tags ?? [])];
  if (typeof fromHeader === "string") tags.push(...fromHeader.split(","));
  return tags.filter(Boolean);
}

export default class CacheHandler {
  async get(key) {
    try {
      const stored = await (await connected()).get(PREFIX + key);
      return stored ? JSON.parse(stored, reviver) : null;
    } catch (err) {
      // A cache that cannot answer is a miss: the page renders again.
      console.error("cache: get failed", err.message);
      return null;
    }
  }

  async set(key, data, ctx) {
    try {
      const entry = JSON.stringify({ value: data, lastModified: Date.now() }, replacer);
      const multi = (await connected()).multi().set(PREFIX + key, entry, { EX: TTL_SECONDS });
      for (const tag of tagsOf(data, ctx)) {
        multi.sAdd(`${PREFIX}tag:${tag}`, key).expire(`${PREFIX}tag:${tag}`, TTL_SECONDS);
      }
      await multi.exec();
    } catch (err) {
      console.error("cache: set failed", err.message);
    }
  }

  async revalidateTag(tags) {
    try {
      for (const tag of [tags].flat()) {
        const setKey = `${PREFIX}tag:${tag}`;
        const keys = await (await connected()).sMembers(setKey);
        await client.del([setKey, ...keys.map((k) => PREFIX + k)]);
      }
    } catch (err) {
      // Entries expire on their own; the page is at most one TTL stale.
      console.error("cache: revalidate failed", err.message);
    }
  }

  resetRequestCache() {}
}
