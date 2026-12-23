import { createFileRoute, useRouter } from "@tanstack/react-router";
import { useState } from "react";
import { addTask, listTasks, toggleTask } from "../server/tasks";

export const Route = createFileRoute("/")({
  loader: () => listTasks(),
  component: Tasks,
});

function Tasks() {
  const tasks = Route.useLoaderData();
  const router = useRouter();
  const [title, setTitle] = useState("");
  const [error, setError] = useState("");

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    try {
      await addTask({ data: { title } });
      setTitle("");
      setError("");
      await router.invalidate();
    } catch (err) {
      setError(err instanceof Error ? err.message : "could not save");
    }
  }

  async function toggle(id: string) {
    try {
      await toggleTask({ data: { id } });
      setError("");
      await router.invalidate();
    } catch (err) {
      setError(err instanceof Error ? err.message : "could not save");
    }
  }

  return (
    <main>
      <h1>Tasks</h1>
      <form onSubmit={submit}>
        <input value={title} onChange={(e) => setTitle(e.target.value)} placeholder="New task" />
        <button type="submit">Add</button>
      </form>
      {error && <p role="alert">{error}</p>}
      <ul>
        {tasks.map((task) => (
          <li key={task.id}>
            <label>
              <input type="checkbox" checked={task.done} onChange={() => toggle(task.id)} />{" "}
              {task.title}
            </label>
          </li>
        ))}
      </ul>
    </main>
  );
}
