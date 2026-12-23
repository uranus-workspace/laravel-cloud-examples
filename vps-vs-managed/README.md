# vps-vs-managed

The same Laravel app run two ways: on a VPS you set up yourself, and on Laravel Cloud. The app is [`../queues-scheduler`](../queues-scheduler): a web page, a queue worker, an hourly scheduled task and Postgres.

| File | What it does |
| --- | --- |
| `vps/provision.sh` | Prepares a fresh Ubuntu 24.04 server: nginx, PHP-FPM, Postgres, supervisor, cron, firewall, automatic security updates, nightly backups, TLS |
| `vps/deploy.sh` | Builds a release next to the live one, swaps a symlink, restarts workers |
| `vps/nginx.conf`, `vps/php-fpm-pool.conf`, `vps/supervisor-worker.conf` | The config files `provision.sh` installs |
| `vps/backup.sh` | Nightly `pg_dump`, kept 14 days, optional copy off the server with rclone |
| `cost.mjs` | Monthly cost of both setups, from the providers' published prices |

## On a VPS

```bash
# on the server, as root
git clone https://github.com/uranus-workspace/laravel-cloud-examples.git /opt/examples
cd /opt/examples/vps-vs-managed/vps
DB_PASSWORD='choose-one' APP_DOMAIN=checks.example.com ./provision.sh

# write /var/www/app/shared/.env (DB_*, APP_KEY, QUEUE_CONNECTION=database)

# as the deploy user
sudo -iu deploy /opt/examples/vps-vs-managed/vps/deploy.sh \
  https://github.com/uranus-workspace/laravel-cloud-examples.git main queues-scheduler
```

Three settings in these files fix problems found while testing them:

- `process_control_timeout = 10s` in `php-fpm.conf`. Without it, the reload at the end of a deploy cut requests in flight and nginx answered 502.
- `$realpath_root` in `nginx.conf`. With `$document_root`, PHP kept serving the previous release after the symlink swap until the realpath cache expired.
- `supervisorctl start` in `deploy.sh`. Supervisor gives up on workers that fail before the first release exists, and `queue:restart` does not bring them back.

## On Laravel Cloud

| VPS piece | Laravel Cloud |
| --- | --- |
| `provision.sh`, OS updates, firewall | nothing to run |
| nginx + PHP-FPM | App cluster (Flex 1 GB) |
| `deploy.sh` | push to the branch, or a deploy hook |
| supervisor + `queue:work` | managed queue (Flex 256 MiB, 0 to 3 workers) |
| cron + `schedule:run` | Scheduler toggle on the App cluster |
| Postgres on the server | Serverless Postgres, same region |
| `backup.sh` | point-in-time restore on the database |
| certbot | custom domain with TLS |

Settings are in [`../queues-scheduler/README.md`](../queues-scheduler/README.md).

## Cost

```bash
node cost.mjs        # three app shapes
node cost.mjs 400    # your own awake hours per month
```

Prices are in the file with the date they were checked. Change them when the price pages change.
