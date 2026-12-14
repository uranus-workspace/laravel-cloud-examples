import { Hono } from 'hono';

// The routes only need a tagged-template query function, so tests can pass a fake.
export type Query = (strings: TemplateStringsArray, ...values: unknown[]) => Promise<any[]>;

const CODE = /^[A-Za-z0-9]{6}$/;

function newCode(): string {
  const alphabet = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  const bytes = crypto.getRandomValues(new Uint8Array(6));
  return Array.from(bytes, (b) => alphabet[b % alphabet.length]).join('');
}

// Laravel Cloud terminates HTTPS at its edge and forwards plain HTTP, so the
// request URL Bun sees starts with http://. The public scheme is in
// X-Forwarded-Proto. The app is only reachable through Cloud's proxy, so the
// header can be trusted here.
function origin(request: Request): string {
  const url = new URL(request.url);
  const proto = request.headers.get('x-forwarded-proto') ?? url.protocol.replace(':', '');
  return `${proto}://${url.host}`;
}

export function createApp(sql: Query) {
  const app = new Hono();

  // Liveness: the process answers, no database call.
  app.get('/up', (c) => c.json({ ok: true }));

  // Readiness: the process can reach the database.
  app.get('/ready', async (c) => {
    try {
      await sql`select 1`;
      return c.json({ ok: true });
    } catch (error) {
      return c.json({ ok: false, error: (error as Error).message }, 503);
    }
  });

  app.post('/links', async (c) => {
    const body = await c.req.json().catch(() => ({}));
    let url: URL;
    try {
      url = new URL(String(body.url ?? ''));
    } catch {
      return c.json({ error: 'url must be an absolute http or https URL' }, 422);
    }
    if (url.protocol !== 'http:' && url.protocol !== 'https:') {
      return c.json({ error: 'url must be an absolute http or https URL' }, 422);
    }

    const [link] = await sql`insert into links (code, url) values (${newCode()}, ${url.href}) returning code, url, hits, created_at`;
    return c.json({ ...link, short_url: `${origin(c.req.raw)}/${link.code}` }, 201);
  });

  app.get('/links/:code', async (c) => {
    const code = c.req.param('code');
    if (!CODE.test(code)) return c.json({ error: 'not found' }, 404);
    const [link] = await sql`select code, url, hits, created_at from links where code = ${code}`;
    return link ? c.json(link) : c.json({ error: 'not found' }, 404);
  });

  // The short link itself: count the hit and redirect in one statement.
  app.get('/:code', async (c) => {
    const code = c.req.param('code');
    if (!CODE.test(code)) return c.notFound();
    const [link] = await sql`update links set hits = hits + 1 where code = ${code} returning url`;
    return link ? c.redirect(link.url, 302) : c.notFound();
  });

  app.onError((error, c) => {
    console.error(error);
    return c.json({ error: 'internal error' }, 500);
  });

  return app;
}
