# Проба (без промени по сайта): кои версии на Filament и други пакети вървят с този Laravel.
PHP=/opt/alt/php85/usr/bin/php
T=$(mktemp -d)
cp "$HOME/pirshestvo.bg/composer.json" "$T/"
cp "$HOME/pirshestvo.bg/composer.lock" "$T/" 2>/dev/null
cd "$T"
COMPOSER_MEMORY_LIMIT=-1 $PHP "$HOME/bin/composer" require --dry-run --no-interaction --no-scripts \
  filament/filament stripe/stripe-php intervention/image spatie/laravel-translatable 2>&1 | grep -iE "Locking|Problem|requires|could not|Installing filament|Installing stripe|Installing intervention|Installing spatie|laravel/framework" | head -40
$PHP "$HOME/bin/composer" show laravel/framework 2>/dev/null | head -3
cd ~; rm -rf "$T"
