import "reflect-metadata";
import { Logger } from "@nestjs/common";
import { NestFactory } from "@nestjs/core";
import { WorkerModule } from "./worker.module";

async function main() {
  const app = await NestFactory.createApplicationContext(WorkerModule);
  // On SIGTERM, Nest closes the worker, which waits for running jobs.
  app.enableShutdownHooks();
  new Logger("Worker").log("waiting for jobs");
}

main();
