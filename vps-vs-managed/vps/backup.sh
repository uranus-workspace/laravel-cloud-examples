#!/usr/bin/env bash
# Nightly dump of the app database, kept for 14 days.
# A copy on the same disk is not a backup: set BACKUP_REMOTE (an rclone
# remote such as r2:app-backups) to send each dump off the server.
set -euo pipefail
DIR=${BACKUP_DIR:-/var/backups/app}
mkdir -p "$DIR"
FILE="$DIR/app-$(date -u +%Y%m%dT%H%M%SZ).sql.gz"
pg_dump --no-owner app | gzip -6 > "$FILE"
find "$DIR" -name 'app-*.sql.gz' -mtime +14 -delete
if [ -n "${BACKUP_REMOTE:-}" ]; then rclone copy "$FILE" "$BACKUP_REMOTE"; fi
echo "$FILE $(du -h "$FILE" | cut -f1)"
