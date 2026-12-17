<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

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
