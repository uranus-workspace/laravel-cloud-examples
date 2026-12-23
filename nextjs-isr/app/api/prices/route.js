import { revalidatePath } from "next/cache";
import { db } from "../../../lib/db.js";

export async function POST(request) {
  if (request.headers.get("authorization") !== `Bearer ${process.env.ADMIN_TOKEN}`) {
    return Response.json({ error: "unauthorized" }, { status: 401 });
  }

  const { sku, price_cents } = await request.json();
  if (typeof sku !== "string" || !Number.isInteger(price_cents) || price_cents < 0) {
    return Response.json({ error: "sku and a whole price_cents are required" }, { status: 422 });
  }

  const { rowCount } = await db().query(
    "update products set price_cents = $2 where sku = $1",
    [sku, price_cents],
  );
  if (rowCount === 0) {
    return Response.json({ error: "no such sku" }, { status: 404 });
  }

  revalidatePath("/prices");

  return Response.json({ sku, price_cents });
}
