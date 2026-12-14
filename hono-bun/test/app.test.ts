import { expect, test } from 'bun:test';
import { createApp, type Query } from '../src/app';

const fake = (rows: any[] | (() => never)): Query => async () => (typeof rows === 'function' ? rows() : rows);

test('up answers without touching the database', async () => {
  const app = createApp(fake(() => { throw new Error('should not be called'); }));
  expect((await app.request('/up')).status).toBe(200);
});

test('ready reports a database failure as 503', async () => {
  const app = createApp(fake(() => { throw new Error('connection refused'); }));
  expect((await app.request('/ready')).status).toBe(503);
});

test('creating a link rejects anything but http and https', async () => {
  const app = createApp(fake([]));
  const res = await app.request('/links', { method: 'POST', body: JSON.stringify({ url: 'javascript:alert(1)' }) });
  expect(res.status).toBe(422);
});

test('creating a link returns its code', async () => {
  const app = createApp(fake([{ code: 'abc234', url: 'https://laravel.com/', hits: 0 }]));
  const res = await app.request('/links', { method: 'POST', body: JSON.stringify({ url: 'https://laravel.com' }) });
  expect(res.status).toBe(201);
  expect((await res.json()).code).toBe('abc234');
});

test('a short link redirects and an unknown one is a 404', async () => {
  expect((await createApp(fake([{ url: 'https://laravel.com/' }])).request('/abc234')).headers.get('location')).toBe('https://laravel.com/');
  expect((await createApp(fake([])).request('/abc234')).status).toBe(404);
});

test('the short URL uses the forwarded scheme', async () => {
  const app = createApp(fake([{ code: 'abc234', url: 'https://laravel.com/', hits: 0 }]));
  const res = await app.request('http://links.example/links', {
    method: 'POST',
    headers: { 'x-forwarded-proto': 'https' },
    body: JSON.stringify({ url: 'https://laravel.com' }),
  });
  expect((await res.json()).short_url).toBe('https://links.example/abc234');
});
