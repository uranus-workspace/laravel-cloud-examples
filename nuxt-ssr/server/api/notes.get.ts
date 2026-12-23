export default defineEventHandler(async () => {
  const { rows } = await db().query(
    "select id, body, created_at from notes order by id desc limit 20",
  );
  return rows;
});
