import { InjectQueue } from "@nestjs/bullmq";
import {
  BadRequestException,
  Body,
  Controller,
  Get,
  HttpCode,
  NotFoundException,
  Param,
  ParseIntPipe,
  Post,
} from "@nestjs/common";
import { Queue } from "bullmq";
import { Db } from "../db";

type CreateExport = { rows?: unknown; failTimes?: unknown };

@Controller("exports")
export class ExportsController {
  constructor(
    private readonly db: Db,
    @InjectQueue("exports") private readonly queue: Queue,
  ) {}

  @Post()
  @HttpCode(202)
  async create(@Body() body: CreateExport) {
    const rows = Number(body?.rows ?? 1000);
    const failTimes = Number(body?.failTimes ?? 0);
    if (!Number.isInteger(rows) || rows < 1 || rows > 100_000) {
      throw new BadRequestException("rows must be between 1 and 100000");
    }
    if (!Number.isInteger(failTimes) || failTimes < 0 || failTimes > 5) {
      throw new BadRequestException("failTimes must be between 0 and 5");
    }

    const { rows: inserted } = await this.db.pool.query<{ id: string }>(
      "insert into exports (rows_requested) values ($1) returning id",
      [rows],
    );
    const id = inserted[0].id;

    // The export's id is the job's id, so a retried request can't queue the
    // same export twice.
    await this.queue.add(
      "build",
      { id, rows, failTimes },
      { jobId: `export-${id}`, attempts: 3, backoff: { type: "exponential", delay: 2000 } },
    );

    return { id, status: "queued" };
  }

  @Get(":id")
  async show(@Param("id", ParseIntPipe) id: number) {
    const { rows } = await this.db.pool.query(
      `select id, status, rows_requested, attempts, error, built_by,
              queued_at, started_at, finished_at
         from exports where id = $1`,
      [id],
    );
    if (rows.length === 0) throw new NotFoundException();
    return rows[0];
  }
}
