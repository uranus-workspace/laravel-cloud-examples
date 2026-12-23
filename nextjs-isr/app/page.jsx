import Link from "next/link";

export default function Home() {
  return (
    <main>
      <h1>Next.js on Laravel Cloud</h1>
      <ul>
        <li><Link href="/now">/now</Link>, rendered on every request</li>
        <li><Link href="/prices">/prices</Link>, regenerated at most once a minute</li>
      </ul>
    </main>
  );
}
