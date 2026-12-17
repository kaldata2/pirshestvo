#!/bin/bash
# Автоматично качване на Pirshestvo.bg от GitHub (вика се от cron всяка минута).
# 1) Ако в main има нови промени - прилага ги и пуска deploy/after-pull.sh.
# 2) Пуска еднократно всеки нов скрипт от deploy/run/ (по име), записва кои са пуснати.
# Логът се държи кратък (последните 400 реда) - нищо не се трупа.
set -u
APP="$HOME/pirshestvo.bg"
LOG="$HOME/.pirshestvo-deploy.log"
DONE="$HOME/.pirshestvo-run-done"
LOCK="$HOME/.pirshestvo-deploy.lock"
exec 9>"$LOCK"; flock -n 9 || exit 0
cd "$APP" || exit 1
touch "$DONE"
git fetch -q origin main 2>>"$LOG" || exit 0
if [ "$(git rev-parse HEAD)" != "$(git rev-parse origin/main)" ]; then
  echo "== $(date '+%d.%m.%Y %H:%M:%S') обновяване до $(git rev-parse --short origin/main)" >>"$LOG"
  git reset -q --hard origin/main >>"$LOG" 2>&1
  [ -x deploy/after-pull.sh ] && deploy/after-pull.sh >>"$LOG" 2>&1
fi
for f in deploy/run/*.sh; do
  [ -e "$f" ] || continue
  n=$(basename "$f")
  grep -qxF "$n" "$DONE" && continue
  echo "== $(date '+%d.%m.%Y %H:%M:%S') пускане на $n" >>"$LOG"
  bash "$f" >>"$LOG" 2>&1; echo "== $n приключи с код $?" >>"$LOG"
  echo "$n" >>"$DONE"
done
# Задачите на заден план (подобряване на снимки и др.) - няма постоянен работник на споделен хостинг.
PHPBIN=/opt/alt/php85/usr/bin/php
# Задачите по график (routes/console.php) - веднъж в минута от същия cron.
[ -f vendor/autoload.php ] && $PHPBIN artisan schedule:run >/dev/null 2>>"$LOG"
[ -f vendor/autoload.php ] && $PHPBIN artisan queue:work --stop-when-empty --max-time=50 --tries=1 --timeout=280 >/dev/null 2>>"$LOG"
tail -n 400 "$LOG" > "$LOG.tmp" && mv "$LOG.tmp" "$LOG"
