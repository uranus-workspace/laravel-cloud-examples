// Monthly cost of one small Laravel app (web, queue, scheduler, Postgres)
// on a VPS and on Laravel Cloud. Prices in USD, checked on 2026-12-23;
// change them when the price pages change.
//   node cost.mjs                 the three shapes below
//   node cost.mjs 300             your own number of awake hours a month

const PRICES = {
  // digitalocean.com/pricing/droplets, Basic Regular. Backups are a
  // percentage of the droplet price (docs.digitalocean.com, Backups).
  droplet1gb: 6.0,
  droplet2gb: 12.0,
  weeklyBackup: 0.2,
  dailyBackup: 0.3,
  // laravel.com/cloud/docs/pricing, US East (Ohio).
  starterPlan: 5.0,
  usageCredit: 5.0,
  flex1gbHour: 0.01786,
  pgCuHour: 0.106,
  pgStorageGb: 0.5,
  queueWorkerHour: 0.00548, // Flex 256 MiB
  queueOpsMillion: 1.0,
  maxBilledHours: 672, // a replica is billed for 28 days at most
};

function vps({ droplet, backup }) {
  const server = PRICES[droplet];
  const backups = server * PRICES[backup];
  return { server, backups, total: server + backups };
}

function cloud({ appHours, dbHours, dbCu = 0.25, dbGb = 1, workerHours = 10, opsMillions = 0.1 }) {
  const hours = (h) => Math.min(h, PRICES.maxBilledHours);
  const compute = hours(appHours) * PRICES.flex1gbHour;
  const database = hours(dbHours) * PRICES.pgCuHour * dbCu + dbGb * PRICES.pgStorageGb;
  const queue = workerHours * PRICES.queueWorkerHour + opsMillions * PRICES.queueOpsMillion;
  const usage = compute + database + queue;
  const total = PRICES.starterPlan + Math.max(0, usage - PRICES.usageCredit);
  return { compute, database, queue, usage, total };
}

// An hourly scheduled task wakes a sleeping app, which then stays awake
// for the sleep timeout (5 minutes by default): 24 x 5 min = 2 h a day.
const SLEEP_TIMEOUT_H = 5 / 60;
const hourlyWakes = (idleHours) => idleHours * SLEEP_TIMEOUT_H;

const shapes = process.argv[2]
  ? [{ name: `${process.argv[2]} awake hours`, hours: Number(process.argv[2]) }]
  : [
      // No visitors at all, only the hourly task.
      { name: 'Quiet: hourly task, no visitors', hours: hourlyWakes(720) },
      // Used 10 h on 22 weekdays; the hourly task wakes it the rest of the time.
      { name: 'Office hours: 10 h on weekdays', hours: 22 * 10 + hourlyWakes(720 - 220) },
      { name: 'Always on', hours: 720 },
    ];

const usd = (n) => `$${n.toFixed(2)}`;
for (const { name, hours } of shapes) {
  // 325 MB of the stack at idle fits in 1 GB; take 2 GB once people use it.
  const v = vps({ droplet: hours > 100 ? 'droplet2gb' : 'droplet1gb', backup: 'dailyBackup' });
  const c = cloud({ appHours: hours, dbHours: hours, workerHours: hours / 20, opsMillions: hours / 1000 });
  console.log(`\n${name} (${hours.toFixed(0)} h awake)`);
  console.log(`  VPS    ${usd(v.total)}  (server ${usd(v.server)} + daily backups ${usd(v.backups)})`);
  console.log(
    `  Cloud  ${usd(c.total)}  (plan $5, usage ${usd(c.usage)}: compute ${usd(c.compute)}, ` +
      `Postgres ${usd(c.database)}, queue ${usd(c.queue)}, minus $5 credit)`,
  );
}
