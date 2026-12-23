import { hostname } from "node:os";
import { db } from "../../lib/db.js";

export const revalidate = 60;

export default async function Prices() {
  const { rows } = await db().query(
    "select sku, name, price_cents from products order by sku",
  );

  return (
    <main>
      <h1>Prices</h1>
      <table>
        <tbody>
          {rows.map((p) => (
            <tr key={p.sku}>
              <td>{p.name}</td>
              <td>${(p.price_cents / 100).toFixed(2)}</td>
            </tr>
          ))}
        </tbody>
      </table>
      <p id="generated">
        Generated at {new Date().toISOString()} by {hostname()}.
      </p>
    </main>
  );
}
