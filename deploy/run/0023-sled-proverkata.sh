# Трие отчета от 0022 и сменя дългите тирета в настройките с обикновено "-" (Setting::put го прави сам).
rm -f public/proverka-3f97f11a9176a6706d6eeb1b.txt
/opt/alt/php85/usr/bin/php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); foreach (App\Models\Setting::all() as $s) { if (preg_match("/[—–]/u", json_encode($s->value, JSON_UNESCAPED_UNICODE))) { App\Models\Setting::put($s->key, $s->value); echo $s->key, PHP_EOL; } }'
