#!/bin/bash
# Пуска се след всяко обновяване от GitHub. Тук ще дойдат composer install, миграции, кеш и т.н.
cd "$HOME/pirshestvo.bg" || exit 1
echo "after-pull: PHP $(php -r 'echo PHP_VERSION;')"
