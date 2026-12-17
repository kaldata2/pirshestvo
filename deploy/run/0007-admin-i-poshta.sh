#!/bin/bash
# Администратор kal@kaldata.com със случайна парола, която никой не знае (задава се през "Забравена парола"),
# и изпращане на писмата през пощата на сървъра вместо запис в лога.
cd "$HOME/pirshestvo.bg" || exit 1
PHP=/opt/alt/php85/usr/bin/php
sed -i 's/^MAIL_MAILER=.*/MAIL_MAILER=sendmail/' .env
grep -q '^MAIL_FROM_ADDRESS=' .env || printf 'MAIL_FROM_ADDRESS=noreply@pirshestvo.bg\nMAIL_FROM_NAME="Пиршество"\n' >> .env
$PHP artisan optimize 2>&1 | tail -n 1
$PHP artisan tinker --execute='$u=App\Models\User::firstOrNew(["email"=>"kal@kaldata.com"]); if(!$u->exists){$u->name="Калин";$u->password=Illuminate\Support\Str::random(40);$u->locale="bg";} $u->role="admin"; $u->save(); echo "администратор: ".$u->email." (".$u->role.")".PHP_EOL; echo "поща: ".config("mail.default")." от ".config("mail.from.address").PHP_EOL;' 2>&1 | tail -n 2
