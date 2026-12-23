import { hostname } from "node:os";
import { connection } from "next/server";

export default async function Now() {
  await connection();

  return (
    <main>
      <h1>Rendered just now</h1>
      <p>At {new Date().toISOString()} by {hostname()}.</p>
    </main>
  );
}
