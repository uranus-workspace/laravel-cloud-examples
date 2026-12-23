export default defineEventHandler(async (event) => {
  const { adminToken } = useRuntimeConfig(event);
  if (!adminToken || getHeader(event, "authorization") !== `Bearer ${adminToken}`) {
    throw createError({ statusCode: 401, statusMessage: "unauthorized" });
  }

  const { body } = await readBody<{ body?: unknown }>(event);
  if (typeof body !== "string" || body.trim() === "" || body.length > 280) {
    throw createError({ statusCode: 422, statusMessage: "body must be 1 to 280 characters" });
  }

  const { rows } = await db().query(
    "insert into notes (body) values ($1) returning id, body, created_at",
    [body.trim()],
  );

  // The stats are cached for a minute; drop them so the next read counts
  // this note. The note is saved either way: if the cache is down, the
  // stats are at most a minute behind.
  try {
    const cache = useStorage("cache");
    for (const key of await cache.getKeys("nitro:handlers:stats")) {
      await cache.removeItem(key);
    }
  } catch (err) {
    console.error("cache: could not clear stats", err);
  }

  setResponseStatus(event, 201);
  return rows[0];
});
