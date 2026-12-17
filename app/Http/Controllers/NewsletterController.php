<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NewsletterController extends Controller
{
    /** Записва абонат и връща личен код за отстъпка (ако е включен). */
    public static function subscribe(string $email, string $source): ?string
    {
        $email = Str::lower(trim($email));
        $sub = NewsletterSubscriber::firstOrNew(['email' => $email]);
        $isNew = ! $sub->exists || $sub->unsubscribed_at;
        $sub->fill(['locale' => app()->getLocale(), 'source' => $sub->source ?? $source, 'unsubscribed_at' => null]);
        $sub->token ??= Str::random(48);
        $sub->confirmed_at ??= now();
        $sub->save();

        $percent = (int) setting('mkt.newsletter_discount', 10);
        if (! $isNew || $percent <= 0 || $source === 'checkout') {
            return null;
        }

        $code = 'ABO-'.Str::upper(Str::random(6));
        Coupon::create([
            'code' => $code, 'type' => 'percent', 'value' => $percent, 'max_uses' => 1,
            'first_order_only' => true, 'ends_at' => now()->addDays(60), 'note' => 'Абонат: '.$email,
        ]);

        return $code;
    }

    public function store(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:160', 'website' => 'nullable|max:0']);
        $code = self::subscribe($data['email'], (string) $request->input('source', 'footer'));

        return back()->with('newsletter', $code ? __('shop.newsletter_code', ['code' => $code, 'percent' => setting('mkt.newsletter_discount', 10)]) : __('shop.newsletter_ok'));
    }

    public function unsubscribe(string $token)
    {
        NewsletterSubscriber::where('token', $token)->update(['unsubscribed_at' => now()]);

        return view('theme::message', ['title' => __('shop.unsubscribed_title'), 'text' => __('shop.unsubscribed_text')]);
    }
}
