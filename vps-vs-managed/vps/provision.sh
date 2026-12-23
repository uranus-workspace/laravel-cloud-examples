#!/usr/bin/env bash
# Prepares a fresh Ubuntu 24.04 server for one Laravel app.
# Run as root: sudo APP_DOMAIN=example.com ./provision.sh
# Safe to run again: every step checks before it changes something.
set -euo pipefail

APP_USER=${APP_USER:-deploy}
APP_DIR=${APP_DIR:-/var/www/app}
APP_DOMAIN=${APP_DOMAIN:-_}
PHP=${PHP:-8.3}
HERE=$(cd "$(dirname "$0")" && pwd)

step() { printf '\n== %s\n' "$*"; }

step "packages"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get install -yq --no-install-recommends \
  nginx supervisor cron ufw fail2ban unattended-upgrades certbot python3-certbot-nginx \
  postgresql postgresql-client git unzip curl ca-certificates \
  "php$PHP-fpm" "php$PHP-cli" "php$PHP-pgsql" "php$PHP-mbstring" "php$PHP-xml" \
  "php$PHP-curl" "php$PHP-zip" "php$PHP-intl" "php$PHP-bcmath" "php$PHP-opcache"
command -v composer >/dev/null || {
  curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
  php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
}

step "user and folders"
id "$APP_USER" >/dev/null 2>&1 || useradd --create-home --shell /bin/bash "$APP_USER"
usermod -aG www-data "$APP_USER"
# deploy.sh reloads php-fpm and starts the workers; allow those two commands only.
cat > /etc/sudoers.d/app-deploy <<SUDO
$APP_USER ALL=(root) NOPASSWD: /usr/bin/systemctl reload php$PHP-fpm
$APP_USER ALL=(root) NOPASSWD: /usr/bin/supervisorctl start app-worker\:*
SUDO
chmod 0440 /etc/sudoers.d/app-deploy
mkdir -p "$APP_DIR"/{releases,shared/storage}
chown -R "$APP_USER":www-data "$APP_DIR"

step "php-fpm pool"
cp "$HERE/php-fpm-pool.conf" "/etc/php/$PHP/fpm/pool.d/app.conf"
sed -i "s/__USER__/$APP_USER/; s/__PHP__/$PHP/" "/etc/php/$PHP/fpm/pool.d/app.conf"
rm -f "/etc/php/$PHP/fpm/pool.d/www.conf"
# Without this, "reload" kills requests in flight and nginx answers 502.
sed -i 's/^;\?process_control_timeout = .*/process_control_timeout = 10s/' "/etc/php/$PHP/fpm/php-fpm.conf"

step "nginx"
sed "s#__ROOT__#$APP_DIR/current/public#; s#__DOMAIN__#$APP_DOMAIN#; s#__PHP__#$PHP#" \
  "$HERE/nginx.conf" > /etc/nginx/sites-available/app
ln -sf /etc/nginx/sites-available/app /etc/nginx/sites-enabled/app
rm -f /etc/nginx/sites-enabled/default
nginx -t

step "queue worker and scheduler"
sed "s#__DIR__#$APP_DIR#; s#__USER__#$APP_USER#" "$HERE/supervisor-worker.conf" \
  > /etc/supervisor/conf.d/app-worker.conf
echo "* * * * * $APP_USER cd $APP_DIR/current && php artisan schedule:run >> /dev/null 2>&1" \
  > /etc/cron.d/app-scheduler

step "database"
sudo -u postgres psql -tAc "select 1 from pg_roles where rolname='app'" | grep -q 1 ||
  sudo -u postgres psql -c "create role app login password '${DB_PASSWORD:?set DB_PASSWORD}'"
sudo -u postgres psql -tAc "select 1 from pg_database where datname='app'" | grep -q 1 ||
  sudo -u postgres createdb -O app app

step "nightly backup"
install -m 0755 "$HERE/backup.sh" /usr/local/bin/app-backup
install -d -m 0700 -o postgres -g postgres /var/backups/app
echo "15 3 * * * postgres /usr/local/bin/app-backup" > /etc/cron.d/app-backup

step "firewall and updates"
ufw allow 22/tcp
ufw allow 80/tcp
ufw allow 443/tcp
ufw --force enable
dpkg-reconfigure -f noninteractive unattended-upgrades

step "start"
systemctl enable --now "php$PHP-fpm" nginx supervisor cron fail2ban postgresql
systemctl reload nginx

if [ "$APP_DOMAIN" != "_" ]; then
  step "tls"
  certbot --nginx -d "$APP_DOMAIN" --non-interactive --agree-tos --register-unsafely-without-email --redirect
fi

echo "Done. Put the app's .env in $APP_DIR/shared/.env, then run deploy.sh."
