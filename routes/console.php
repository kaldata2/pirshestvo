<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Създава или обновява администратор: php artisan admin:create
Artisan::command('admin:create', function () {
    $email = $this->ask('Имейл');
    $name = $this->ask('Име', 'Администратор');
    $password = $this->secret('Парола (поне 10 знака)');
    if (! $email || strlen((string) $password) < 10) {
        $this->error('Нужни са имейл и парола от поне 10 знака.');

        return 1;
    }
    $user = \App\Models\User::firstOrNew(['email' => $email]);
    $user->name = $name;
    $user->password = $password;
    $user->role = 'admin';
    $user->save();
    $this->info('Готово. Вход: '.url('/'.config('site.admin_path')));
})->purpose('Създава администратор за /admin');

// По-малък CSS: прави site.min.css до всеки site.css (пуска се при всяко качване).
Artisan::command('site:minify', function () {
    foreach (glob(public_path('themes/*/site.css')) as $file) {
        $css = (string) file_get_contents($file);
        $css = preg_replace('#/\*.*?\*/#s', '', $css);
        $css = preg_replace('/\s+/', ' ', $css);
        $css = preg_replace('/\s*([{};:,>])\s*/', '$1', $css);
        $css = str_replace(';}', '}', trim($css));
        file_put_contents(substr($file, 0, -4).'.min.css', $css);
        $this->info(basename(dirname($file)).': '.round(filesize($file) / 1024, 1).' KB -> '.round(strlen($css) / 1024, 1).' KB');
    }
})->purpose('Минифицира стиловете на темите');

// Бюлетин: непотвърдените имейли се трият след 7 дни, отписаните - след 30 (нищо ненужно не се пази).
Artisan::command('newsletter:prune', function () {
    $pending = \App\Models\NewsletterSubscriber::whereNull('confirmed_at')->where('created_at', '<', now()->subDays(7))->delete();
    $gone = \App\Models\NewsletterSubscriber::whereNotNull('unsubscribed_at')->where('unsubscribed_at', '<', now()->subDays(30))->delete();
    $this->info("непотвърдени: $pending, отписани: $gone");
})->purpose('Трие непотвърдените и отписаните абонати');
Schedule::command('newsletter:prune')->dailyAt('03:40');

// Писмо за отзив: ден след доставката (до 7 дни), между 10:00 и 20:00, веднъж на поръчка.
Artisan::command('reviews:ask', function () {
    if (! setting('mkt.reviews', true)) {
        return;
    }
    $hour = (int) now()->timezone(config('app.timezone'))->format('G');
    if ($hour < 10 || $hour >= 20) {
        return;
    }
    $n = 0;
    \App\Models\Order::whereNull('review_asked_at')->whereNotNull('email')
        ->whereNotIn('status', ['new', 'cancelled'])
        ->where('delivery_date', '>=', now()->subDays(7)->startOfDay())->where('delivery_date', '<', now()->startOfDay())
        ->whereDoesntHave('review')
        ->limit(40)->get()
        ->each(function ($order) use (&$n) {
            try {
                \Illuminate\Support\Facades\Mail::to($order->email)->locale($order->locale ?: 'bg')->send(new \App\Mail\ReviewRequestMail($order));
                $order->update(['review_asked_at' => now()]);
                $n++;
            } catch (\Throwable $e) {
                report($e);
            }
        });
    $this->info("писма за отзив: $n");
})->purpose('Праща молба за отзив ден след доставката');
Schedule::command('reviews:ask')->hourly();

// Поръчка с карта, която не е платена до 3 часа от последния опит (страницата за плащане е отворена 2 часа), се отказва сама
// и връща ваучера и кода за отстъпка - иначе те остават заети от поръчка, която никога няма да се изпълни.
Artisan::command('orders:expire-unpaid', function () {
    $n = 0;
    \App\Models\Order::where('payment_method', 'card')->where('payment_status', 'pending')->where('status', 'new')
        ->where('total_cents', '>', 0)->where('updated_at', '<', now()->subMinutes(\App\Support\Stripe::PAY_MINUTES + 60))
        ->limit(100)->get()->each(function ($order) use (&$n) {
            $order->update(['status' => 'cancelled']);
            $n++;
        });
    $this->info("отказани неплатени поръчки: $n");
})->purpose('Отказва неплатените поръчки с карта и връща ваучера и кода');
Schedule::command('orders:expire-unpaid')->everyFifteenMinutes();

