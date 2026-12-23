import { hostname } from "node:os";

// A slow query, cached for a minute. pg_sleep stands in for the kind of
// report that takes a quarter of a second to add up.
export default defineCachedEventHandler(
  async () => {
    const { rows } = await db().query(
      "select count(*)::int as notes, max(created_at) as latest, pg_sleep(0.25) from notes",
    );
    return {
      notes: rows[0].notes,
      latest: rows[0].latest,
      computedAt: new Date().toISOString(),
      computedBy: hostname(),
    };
  },
  { name: "stats", maxAge: 60, swr: false },
);
