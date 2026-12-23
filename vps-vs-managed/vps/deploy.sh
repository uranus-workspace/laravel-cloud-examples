#!/usr/bin/env bash
# Builds a new release next to the live one, then swaps a symlink.
# Usage, as the deploy user: ./deploy.sh <git-url> [branch] [subfolder]
set -euo pipefail

REPO=${1:?git url}
BRANCH=${2:-main}
SUBDIR=${3:-.}
APP_DIR=${APP_DIR:-/var/www/app}
PHP=${PHP:-8.3}
KEEP=${KEEP:-5}

RELEASE="$APP_DIR/releases/$(date -u +%Y%m%d%H%M%S)"
SRC=$(mktemp -d)
start=$(date +%s)

git clone --quiet --depth 1 --branch "$BRANCH" "$REPO" "$SRC"
mkdir -p "$RELEASE"
cp -a "$SRC/$SUBDIR/." "$RELEASE/"
rm -rf "$SRC"

cd "$RELEASE"
rm -rf storage
ln -s "$APP_DIR/shared/storage" storage
ln -s "$APP_DIR/shared/.env" .env
mkdir -p "$APP_DIR"/shared/storage/{app/public,framework/{cache,sessions,views},logs}

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --quiet
php artisan migrate --force
php artisan optimize

# The swap: ln + mv is atomic, so no request sees a missing "current".
ln -sfn "$RELEASE" "$APP_DIR/current.new"
mv -T "$APP_DIR/current.new" "$APP_DIR/current"

# Workers hold the old code in memory until they restart. queue:restart
# asks running workers to stop after their job; supervisor starts them
# again. "start" covers workers that gave up before the first release.
php artisan queue:restart
sudo /usr/bin/supervisorctl start 'app-worker:*' >/dev/null
sudo /usr/bin/systemctl reload "php$PHP-fpm"

ls -1dt "$APP_DIR"/releases/* | tail -n +$((KEEP + 1)) | xargs -r rm -rf
echo "Live: $RELEASE ($(( $(date +%s) - start )) s)"
