<?php

namespace App\Http\Controllers;

use App\Mail\NewsletterConfirm;
use App\Models\Coupon;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NewsletterController extends Controller
{
    /** Записва абонат и праща писмо за потвърждение (двойно потвърждение). */
    public static function subscribe(string $email, string $source): void
    {
        $email = Str::lower(trim($email));
        $sub = NewsletterSubscriber::firstOrNew(['email' => $email]);
        if ($sub->exists && $sub->confirmed_at && ! $sub->unsubscribed_at) {
            return;
        }
        // Чакащ потвърждение: писмото не се праща отново по-често от веднъж на 15 минути.
        if ($sub->exists && ! $sub->confirmed_at && ! $sub->unsubscribed_at && $sub->updated_at?->gt(now()->subMinutes(15))) {
            return;
        }
        $sub->fill(['locale' => app()->getLocale(), 'source' => $sub->source ?? $source, 'unsubscribed_at' => null, 'confirmed_at' => null]);
        $sub->token ??= Str::random(48);
        $sub->save();
        try {
            Mail::to($email)->locale($sub->locale)->send(new NewsletterConfirm($sub));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function store(Request $request)
    {
        \App\Support\Bots::check($request, turnstile: false);
        $data = $request->validate(['email' => 'required|email|max:160', 'website' => 'nullable|max:0']);
        $source = (string) $request->input('source', 'footer');
        self::subscribe($data['email'], in_array($source, ['footer', 'home', 'popup'], true) ? $source : 'footer');

        return back()->with('newsletter', __('shop.newsletter_check'));
    }

    /** Връзката от писмото: потвърждава и дава личния код за отстъпка (веднъж). */
    public function confirm(string $token)
    {
        $sub = NewsletterSubscriber::where('token', $token)->firstOrFail();
        $text = __('shop.newsletter_ok');
        if (! $sub->confirmed_at) {
            $sub->update(['confirmed_at' => now(), 'unsubscribed_at' => null]);
            $percent = (int) setting('mkt.newsletter_discount', 0);
            if ($percent > 0 && ! Coupon::where('note', 'Абонат: '.$sub->email)->exists()) {
                $code = 'ABO-'.Str::upper(Str::random(6));
                Coupon::create(['code' => $code, 'type' => 'percent', 'value' => $percent, 'max_uses' => 1, 'first_order_only' => true, 'ends_at' => now()->addDays(60), 'note' => 'Абонат: '.$sub->email]);
                $text = __('shop.newsletter_code', ['code' => $code, 'percent' => $percent]);
            }
        }

        return view('theme::message', ['title' => __('shop.confirmed_title'), 'text' => $text]);
    }

    public function unsubscribe(string $token)
    {
        NewsletterSubscriber::where('token', $token)->update(['unsubscribed_at' => now()]);

        return view('theme::message', ['title' => __('shop.unsubscribed_title'), 'text' => __('shop.unsubscribed_text')]);
    }
}
