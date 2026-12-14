# shared-hosting-move

A small Laravel 13 photo log, the kind of app that usually lives on shared hosting, plus the tools to move it to Laravel Cloud.

- `scripts/export-from-shared-host.sh` dumps the MySQL database and archives `storage/app/public` on the old host.
- `php artisan files:push {from} {to} [--dry-run]` copies files from one disk to another, for example from the local disk to a Cloud bucket.
- Uploads go through the default filesystem disk, so attaching a bucket as the default disk is the only change the code needs.
- The daily cleanup that a cPanel cron used to run is in `routes/console.php`, for the Cloud scheduler.

Deploy it on Laravel Cloud with this folder as the root directory.
