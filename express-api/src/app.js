import express from 'express';

export function createApp(db) {
  const app = express();
  // Laravel Cloud terminates HTTPS at its edge and forwards plain HTTP with
  // X-Forwarded-* headers. Trusting them makes req.protocol report https.
  // The app is only reachable through Cloud's proxy, so trusting it is safe.
  app.set('trust proxy', true);
  app.use(express.json({ limit: '100kb' }));

  // Liveness: the process answers. No database call, so a slow database
  // does not get the container restarted.
  app.get('/up', (req, res) => res.json({ ok: true }));

  // Readiness: the process can reach the database.
  app.get('/ready', async (req, res) => {
    try {
      await db.query('select 1');
      res.json({ ok: true });
    } catch (error) {
      res.status(503).json({ ok: false, error: error.message });
    }
  });

  app.get('/tasks', async (req, res) => {
    const { rows } = await db.query('select id, title, done, created_at from tasks order by id desc limit 100');
    res.json(rows);
  });

  app.post('/tasks', async (req, res) => {
    const title = typeof req.body?.title === 'string' ? req.body.title.trim() : '';
    if (title === '' || title.length > 200) {
      return res.status(422).json({ error: 'title is required, up to 200 characters' });
    }

    const { rows } = await db.query('insert into tasks (title) values ($1) returning id, title, done, created_at', [title]);
    res.status(201).json(rows[0]);
  });

  app.patch('/tasks/:id', async (req, res) => {
    const id = Number(req.params.id);
    if (!Number.isInteger(id) || typeof req.body?.done !== 'boolean') {
      return res.status(422).json({ error: 'done must be true or false' });
    }

    const { rows } = await db.query('update tasks set done = $1 where id = $2 returning id, title, done, created_at', [req.body.done, id]);
    if (rows.length === 0) {
      return res.status(404).json({ error: 'not found' });
    }
    res.json(rows[0]);
  });

  // What the app sees about the request it is answering.
  app.get('/whoami', (req, res) => {
    res.json({ protocol: req.protocol, ip: req.ip, host: req.hostname });
  });

  app.use((error, req, res, next) => {
    console.error(error);
    res.status(500).json({ error: 'internal error' });
  });

  return app;
}
