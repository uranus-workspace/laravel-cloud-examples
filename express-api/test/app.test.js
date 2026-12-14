import assert from 'node:assert/strict';
import { test } from 'node:test';
import { createApp } from '../src/app.js';

function fakeDb(handler) {
  return { query: async (sql, params) => handler(sql, params) };
}

async function request(app, method, path, body) {
  const server = app.listen(0);
  const { port } = server.address();
  try {
    const res = await fetch(`http://localhost:${port}${path}`, {
      method,
      headers: { 'content-type': 'application/json' },
      body: body ? JSON.stringify(body) : undefined,
    });
    return { status: res.status, body: await res.json() };
  } finally {
    server.close();
  }
}

test('up answers without touching the database', async () => {
  const app = createApp(fakeDb(() => { throw new Error('should not be called'); }));
  assert.equal((await request(app, 'GET', '/up')).status, 200);
});

test('ready reports a database failure as 503', async () => {
  const app = createApp(fakeDb(() => { throw new Error('connection refused'); }));
  const res = await request(app, 'GET', '/ready');
  assert.equal(res.status, 503);
  assert.equal(res.body.ok, false);
});

test('creating a task validates the title', async () => {
  const app = createApp(fakeDb(() => ({ rows: [] })));
  assert.equal((await request(app, 'POST', '/tasks', { title: '  ' })).status, 422);
});

test('creating a task returns the inserted row', async () => {
  const app = createApp(fakeDb((sql, params) => ({ rows: [{ id: 1, title: params[0], done: false }] })));
  const res = await request(app, 'POST', '/tasks', { title: 'Ship it' });
  assert.equal(res.status, 201);
  assert.equal(res.body.title, 'Ship it');
});

test('updating a missing task is a 404', async () => {
  const app = createApp(fakeDb(() => ({ rows: [] })));
  assert.equal((await request(app, 'PATCH', '/tasks/9', { done: true })).status, 404);
});

test('whoami trusts the forwarded protocol', async () => {
  const app = createApp(fakeDb(() => []));
  const server = app.listen(0);
  try {
    const res = await fetch(`http://localhost:${server.address().port}/whoami`, { headers: { 'x-forwarded-proto': 'https' } });
    assert.equal((await res.json()).protocol, 'https');
  } finally {
    server.close();
  }
});
