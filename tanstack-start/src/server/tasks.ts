import { createServerFn } from "@tanstack/react-start";
import { db } from "./db";

// node-postgres returns bigint columns as strings, so the id stays a string
// all the way to the browser and back.
export type Task = { id: string; title: string; done: boolean };

export const listTasks = createServerFn({ method: "GET" }).handler(async () => {
  const { rows } = await db().query<Task>(
    "select id, title, done from tasks order by id desc limit 50",
  );
  return rows;
});

export const addTask = createServerFn({ method: "POST" })
  .validator((input: { title: string }) => {
    const title = typeof input?.title === "string" ? input.title.trim() : "";
    if (title.length < 1 || title.length > 120) {
      throw new Error("title must be 1 to 120 characters");
    }
    return { title };
  })
  .handler(async ({ data }) => {
    const { rows } = await db().query<Task>(
      "insert into tasks (title) values ($1) returning id, title, done",
      [data.title],
    );
    return rows[0];
  });

export const toggleTask = createServerFn({ method: "POST" })
  .validator((input: { id: string }) => {
    if (typeof input?.id !== "string" || !/^[0-9]{1,18}$/.test(input.id)) {
      throw new Error("id must be a task id");
    }
    return { id: input.id };
  })
  .handler(async ({ data }) => {
    await db().query("update tasks set done = not done where id = $1", [data.id]);
  });
