import assert from "node:assert/strict";
import { test } from "node:test";
import CacheHandler from "../cache-handler.js";

test("an entry with a Buffer and a Map survives the round trip", { skip: !process.env.REDIS_URL }, async () => {
  const cache = new CacheHandler();
  const data = {
    kind: "APP_PAGE",
    html: "<p>hi</p>",
    rscData: Buffer.from("rsc"),
    segmentData: new Map([["/prices", Buffer.from("seg")]]),
    headers: { "x-next-cache-tags": "_N_T_/prices,prices" },
  };

  await cache.set("test-key", data, {});
  const entry = await cache.get("test-key");

  assert.equal(entry.value.html, "<p>hi</p>");
  assert.ok(Buffer.isBuffer(entry.value.rscData));
  assert.equal(entry.value.segmentData.get("/prices").toString(), "seg");

  await cache.revalidateTag("prices");
  assert.equal(await cache.get("test-key"), null);
});

test("a cache that is down is a miss, not an error", async () => {
  const before = process.env.REDIS_URL;
  process.env.REDIS_URL = "redis://127.0.0.1:1";
  const { default: Fresh } = await import(`../cache-handler.js?down=${Date.now()}`);
  const cache = new Fresh();

  assert.equal(await cache.get("anything"), null);
  await cache.set("anything", { kind: "APP_PAGE" }, {});
  await cache.revalidateTag("anything");

  process.env.REDIS_URL = before;
});
