#!/bin/bash
# Работното време на два реда: преди "Съб." идва нов ред.
cd "$HOME/pirshestvo.bg" || exit 1
/opt/alt/php85/usr/bin/php artisan tinker --execute='$h = (string) setting("contact.hours"); $n = preg_replace("/\s*-\s*(Съб)/u", "\n$1", $h); if ($n !== $h) { App\Models\Setting::put("contact.hours", $n); } echo str_replace("\n", " | ", (string) setting("contact.hours")).PHP_EOL;' 2>&1 | tail -1
