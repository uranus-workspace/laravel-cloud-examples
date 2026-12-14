#!/usr/bin/env bash
# Run this over SSH on the shared host, from the app's directory.
# It writes two files next to the app: the database dump and the uploads archive.
set -euo pipefail

# Read the connection settings from the app's own .env file.
set -a; source .env; set +a

stamp=$(date +%Y%m%d-%H%M)

# MySQL's mysqldump needs --set-gtid-purged=OFF for the import into Laravel MySQL.
# MariaDB's mysqldump, common on shared hosts, does not know the flag.
gtid=""
if mysqldump --help 2>/dev/null | grep -q set-gtid-purged; then gtid="--set-gtid-purged=OFF"; fi

mysqldump $gtid \
  --host="$DB_HOST" --port="${DB_PORT:-3306}" \
  --user="$DB_USERNAME" --password="$DB_PASSWORD" \
  --single-transaction --skip-extended-insert --no-tablespaces \
  "$DB_DATABASE" > "../db-$stamp.sql"

tar -czf "../uploads-$stamp.tar.gz" -C storage/app/public .

ls -lh "../db-$stamp.sql" "../uploads-$stamp.tar.gz"
