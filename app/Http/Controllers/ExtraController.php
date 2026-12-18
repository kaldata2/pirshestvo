<?php

namespace App\Http\Controllers;

use App\Models\GalleryAlbum;
use App\Models\GiftVoucher;
use App\Models\Review;
use App\Support\Bots;
use App\Support\Stripe;
use Illuminate\Http\Request;

/** Отзиви, галерия и подаръчни ваучери. */
class ExtraController extends Controller
{
    public function reviews()
    {
        $reviews = Review::approved()->latest()->paginate(20);

        return view('theme::reviews', ['reviews' => $reviews, 'stats' => self::reviewStats()]);
    }

    public function reviewStore(Request $request)
    {
        Bots::check($request);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:160',
            'event' => 'nullable|string|max:120',
            'rating' => 'required|integer|min:1|max:5',
            'text' => 'required|string|min:10|max:2000',
            'consent' => 'accepted',
        ]);
        unset($data['consent']);
        Review::create($data + ['locale' => app()->getLocale(), 'is_approved' => false]);

        return redirect(lr('reviews').'#write')->with('status', __('extra.review_thanks'));
    }

    /** Отзив по поръчка: връзката от писмото след доставката (подписана, без вход). */
    public function reviewOrder(Request $request, string $number)
    {
        $order = \App\Models\Order::where('number', $number)->firstOrFail();

        return view('theme::review-order', [
            'order' => $order,
            'done' => Review::where('order_id', $order->id)->exists(),
            'rating' => max(1, min(5, (int) $request->query('r', 5))),
            'action' => $request->fullUrl(),
        ]);
    }

    public function reviewOrderStore(Request $request, string $number)
    {
        $order = \App\Models\Order::where('number', $number)->firstOrFail();
        if (Review::where('order_id', $order->id)->exists()) {
            return redirect($request->fullUrl());
        }
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'event' => 'nullable|string|max:120',
            'rating' => 'required|integer|min:1|max:5',
            'text' => 'required|string|min:10|max:2000',
            'consent' => 'accepted',
        ]);
        unset($data['consent']);
        Review::create($data + ['order_id' => $order->id, 'email' => $order->email, 'locale' => app()->getLocale(), 'is_approved' => false]);

        return redirect(lr('reviews'))->with('status', __('extra.review_thanks'));
    }

    /** Брой одобрени отзиви и средна оценка (за звездичките и микроданните). */
    public static function reviewStats(): array
    {
        $q = Review::approved();

        return ['count' => (clone $q)->count(), 'avg' => round((float) (clone $q)->avg('rating'), 1)];
    }

    public function gallery()
    {
        return view('theme::gallery', ['albums' => GalleryAlbum::active()->with('photos')->orderByDesc('event_date')->orderBy('sort_order')->get()]);
    }

    public function album(GalleryAlbum $album)
    {
        abort_unless($album->is_active, 404);

        return view('theme::album', ['album' => $album->load('photos')]);
    }

    public function voucher()
    {
        return view('theme::voucher', ['amounts' => [5000, 10000, 15000, 20000]]);
    }

    public function voucherStore(Request $request)
    {
        Bots::check($request);
        abort_unless(CheckoutController::cardEnabled(), 403);
        $data = $request->validate([
            'amount' => 'required|numeric|min:20|max:1000',
            'buyer_name' => 'required|string|max:120',
            'buyer_email' => 'required|email|max:160',
            'recipient_name' => 'nullable|string|max:120',
            'recipient_email' => 'nullable|email|max:160',
            'message' => 'nullable|string|max:500',
            'terms' => 'accepted',
        ]);
        $voucher = GiftVoucher::create([
            'amount_cents' => (int) round(((float) $data['amount']) * 100),
            'buyer_name' => $data['buyer_name'], 'buyer_email' => $data['buyer_email'],
            'recipient_name' => $data['recipient_name'] ?? null, 'recipient_email' => $data['recipient_email'] ?? null,
            'message' => $data['message'] ?? null, 'locale' => app()->getLocale(),
        ]);
        try {
            return redirect()->away(Stripe::voucherUrl($voucher));
        } catch (\Throwable $e) {
            report($e);
            $voucher->update(['status' => 'cancelled']);

            return back()->withErrors(['amount' => __('extra.voucher_card_off')])->withInput();
        }
    }

    public function voucherDone(Request $request, string $token)
    {
        $voucher = GiftVoucher::where('token', $token)->firstOrFail();
        if ($voucher->status === 'pending' && $request->query('session_id')) {
            Stripe::confirmVoucher($voucher, (string) $request->query('session_id'));
            $voucher->refresh();
        }

        return view('theme::voucher-done', ['voucher' => $voucher]);
    }
}
