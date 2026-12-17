<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Защита от ботове: Cloudflare Turnstile (ако ключовете са въведени в Настройки),
 * плюс скрито поле-капан и ограничение на честотата по маршрутите.
 */
class Bots
{
    public static function siteKey(): ?string
    {
        return setting('bot.turnstile_site') && Setting::secret('bot.turnstile_secret') ? (string) setting('bot.turnstile_site') : null;
    }

    /** Спира заявката с грешка във формата, ако проверката не мине. */
    /** @param  bool  $turnstile  false - само капанът (бюлетинът: има потвърждение по имейл и формата е на всяка страница) */
    public static function check(Request $request, bool $turnstile = true): void
    {
        if (filled($request->input('website'))) {
            abort(422);
        }
        if (! $turnstile || ! self::siteKey()) {
            return;
        }
        $ok = false;
        try {
            $ok = (bool) Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => Setting::secret('bot.turnstile_secret'),
                'response' => (string) $request->input('cf-turnstile-response'),
                'remoteip' => $request->ip(),
            ])->json('success');
        } catch (\Throwable $e) {
            report($e);
            $ok = true; // Cloudflare не отговаря: не спираме клиентите, остават капанът и ограничението.
        }
        if (! $ok) {
            throw ValidationException::withMessages(['bot' => __('shop.bot_failed')]);
        }
    }
}
