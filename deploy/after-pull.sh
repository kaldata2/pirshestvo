#!/bin/bash
# Пуска се след всяко обновяване от GitHub (от deploy/pull.sh).
set -u
APP="$HOME/pirshestvo.bg"
cd "$APP" || exit 1
# В cron "php" е php-cgi, затова ползваме CLI на PHP 8.5 директно
PHP=/opt/alt/php85/usr/bin/php
[ -x "$PHP" ] || PHP=/usr/local/bin/php
COMPOSER="$HOME/bin/composer"

# 0) Старият кеш на настройките и маршрутите се изтрива преди всичко друго:
#    с него новият код не може да тръгне (липсващи нови ключове в config).
rm -f bootstrap/cache/config.php bootstrap/cache/routes-*.php bootstrap/cache/events.php bootstrap/cache/packages.php bootstrap/cache/services.php bootstrap/cache/filament/*.php 2>/dev/null

# 1) Composer (веднъж се сваля в ~/bin)
if [ ! -x "$COMPOSER" ]; then
  mkdir -p "$HOME/bin"
  $PHP -r "copy('https://getcomposer.org/installer', '/tmp/cs-$USER.php');" && \
  $PHP "/tmp/cs-$USER.php" --quiet --install-dir="$HOME/bin" --filename=composer && rm -f "/tmp/cs-$USER.php"
fi

# 2) Зависимости - само когато списъкът или заключените версии са се сменили, или ги няма.
#    Версиите са заключени в composer.lock (записва го работният поток update-libs.yml след минали тестове):
#    сървърът слага точно тях и никога не тегли по-нови сам.
SUM=$(cat composer.json composer.lock 2>/dev/null | md5sum | cut -d' ' -f1)
if [ ! -d vendor ] || [ "$(cat storage/.composer-sum 2>/dev/null)" != "$SUM" ]; then
  if [ -f composer.lock ]; then
    echo "composer: инсталиране на заключените версии"
    OUT=$(COMPOSER_MEMORY_LIMIT=-1 $PHP "$COMPOSER" install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress 2>&1); CODE=$?
  else
    echo "composer: няма composer.lock - инсталиране на най-новите версии"
    OUT=$(COMPOSER_MEMORY_LIMIT=-1 $PHP "$COMPOSER" update --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress 2>&1); CODE=$?
  fi
  echo "$OUT" | tail -n 5
  if [ $CODE -eq 0 ]; then echo "$SUM" > storage/.composer-sum; else echo "composer: ГРЕШКА (код $CODE) - остават старите библиотеки"; fi
fi

# 3) .env и база данни - само първия път
if [ ! -f .env ]; then
  echo "първа настройка: база данни и .env"
  CP_USER="$USER"; DB="${CP_USER}_pirsh"; PASS="$(tr -dc 'A-Za-z0-9' </dev/urandom | head -c 28)Q7x"
  uapi Mysql create_database name="$DB" >/dev/null
  uapi Mysql create_user name="$DB" password="$PASS" >/dev/null
  uapi Mysql set_privileges_on_database user="$DB" database="$DB" privileges="ALL PRIVILEGES" >/dev/null
  cat > .env <<ENV
APP_NAME="Пиршество"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://pirshestvo.bg
APP_LOCALE=bg
APP_FALLBACK_LOCALE=bg
APP_TIMEZONE=Europe/Sofia

LOG_CHANNEL=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=$DB
DB_USERNAME=$DB
DB_PASSWORD=$PASS

SESSION_DRIVER=database
SESSION_LIFETIME=120
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=log
ENV
  chmod 600 .env
fi
grep -q '^APP_KEY=$' .env && $PHP artisan key:generate --force

# 4) Laravel
mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
$PHP artisan migrate --force 2>&1 | tail -n 3
$PHP artisan storage:link --force >/dev/null 2>&1
$PHP artisan filament:assets >/dev/null 2>&1
$PHP artisan optimize:clear >/dev/null 2>&1
$PHP artisan site:minify 2>&1 | tail -n 2
$PHP artisan optimize 2>&1 | tail -n 2
echo "after-pull: готово, PHP $($PHP -r 'echo PHP_VERSION;')"
