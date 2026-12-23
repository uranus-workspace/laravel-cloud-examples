import { OnWorkerEvent, Processor, WorkerHost } from "@nestjs/bullmq";
import { Logger } from "@nestjs/common";
import { Job } from "bullmq";
import { hostname } from "node:os";
import { setTimeout as sleep } from "node:timers/promises";
import { Db } from "../db";

type BuildExport = { id: string; rows: number; failTimes: number };

@Processor("exports", { concurrency: 2 })
export class ExportsProcessor extends WorkerHost {
  private readonly logger = new Logger(ExportsProcessor.name);

  constructor(private readonly db: Db) {
    super();
  }

  async process(job: Job<BuildExport>) {
    const { id, rows, failTimes } = job.data;
    const attempt = job.attemptsMade + 1;

    await this.db.pool.query(
      `update exports set status = 'running', attempts = $2, built_by = $3,
              started_at = coalesce(started_at, now())
        where id = $1`,
      [id, attempt, hostname()],
    );

    // Stands in for real work: about a second per 1,000 rows.
    await sleep(Math.min(rows, 30_000));

    if (attempt <= failTimes) {
      throw new Error(`simulated failure on attempt ${attempt}`);
    }

    await this.db.pool.query(
      "update exports set status = 'done', error = null, finished_at = now() where id = $1",
      [id],
    );
  }

  @OnWorkerEvent("failed")
  async failed(job: Job<BuildExport>, err: Error) {
    const final = job.attemptsMade >= (job.opts.attempts ?? 1);
    this.logger.warn(`export ${job.data.id} attempt ${job.attemptsMade} failed: ${err.message}`);
    await this.db.pool.query("update exports set status = $2, error = $3 where id = $1", [
      job.data.id,
      final ? "failed" : "retrying",
      err.message,
    ]);
  }
}
