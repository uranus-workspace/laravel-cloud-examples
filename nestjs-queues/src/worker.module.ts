import { BullModule } from "@nestjs/bullmq";
import { Module } from "@nestjs/common";
import { Db } from "./db";
import { ExportsProcessor } from "./exports/exports.processor";
import { redisConnection } from "./redis";

@Module({
  imports: [
    BullModule.forRoot({ connection: redisConnection() }),
    BullModule.registerQueue({ name: "exports" }),
  ],
  providers: [Db, ExportsProcessor],
})
export class WorkerModule {}
