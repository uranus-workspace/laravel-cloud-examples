import { BullModule } from "@nestjs/bullmq";
import { Module } from "@nestjs/common";
import { Db } from "./db";
import { ExportsController } from "./exports/exports.controller";
import { HealthController } from "./health.controller";
import { redisConnection } from "./redis";

@Module({
  imports: [
    BullModule.forRoot({ connection: redisConnection() }),
    BullModule.registerQueue({ name: "exports" }),
  ],
  controllers: [ExportsController, HealthController],
  providers: [Db],
})
export class AppModule {}
