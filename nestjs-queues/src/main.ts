import "reflect-metadata";
import { NestFactory } from "@nestjs/core";
import { AppModule } from "./app.module";

async function main() {
  const app = await NestFactory.create(AppModule);
  app.enableShutdownHooks();
  // No host: Node listens on every address, IPv6 included.
  await app.listen(Number(process.env.PORT ?? 3000));
}

main();
