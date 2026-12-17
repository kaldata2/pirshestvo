#!/bin/bash
# Webhook в Stripe с ключ, записан направо в настройките, и включване на плащането с карта.
cd "$HOME/pirshestvo.bg" || exit 1
PHP=/opt/alt/php85/usr/bin/php
$PHP artisan stripe:webhook 2>&1 | tail -1
$PHP artisan tinker --execute='App\Models\Setting::put("pay.card", true); Illuminate\Support\Facades\Cache::flush(); echo "карта: ".(App\Http\Controllers\CheckoutController::cardEnabled() ? "включена" : "изключена")." | webhook ключ: ".(str_starts_with((string) App\Models\Setting::secret("pay.stripe_webhook"), "whsec_") ? "записан" : "липсва").PHP_EOL;' 2>&1 | tail -1
