<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class PageController extends Controller
{
    public function home()
    {
        return view('theme::home', [
            'featured' => Product::active()->with('images')->where('is_featured', true)->orderBy('sort_order')->take(8)->get(),
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'reviews' => \App\Models\Review::approved()->latest()->take(3)->get(),
            'packages' => \App\Models\Package::withAll()->active()->where('is_featured', true)->orderBy('sort_order')->take(3)->get(),
            'photos' => \App\Models\GalleryPhoto::with('album')->whereHas('album', fn ($q) => $q->where('is_active', true))->latest()->take(6)->get(),
        ]);
    }

    public function office()
    {
        return view('theme::office', [
            'products' => Product::active()->with('images')->whereHas('category', fn ($q) => $q->where('slug', 'ofis'))->orderBy('sort_order')->get(),
        ]);
    }

    public function page(\App\Models\Page $page)
    {
        abort_unless($page->is_active, 404);

        return view('theme::page', ['page' => $page]);
    }

    public function contactStore(\Illuminate\Http\Request $request)
    {
        \App\Support\Bots::check($request);
        $data = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|max:160',
            'phone' => 'nullable|string|max:40', 'message' => 'required|string|max:3000', 'consent' => 'accepted',
        ]);
        unset($data['consent']);
        $msg = \App\Models\ContactMessage::create($data + ['locale' => app()->getLocale()]);
        try {
            if ($admin = setting('contact.email')) {
                \Illuminate\Support\Facades\Mail::send('mail.contact', ['msg' => $msg], fn ($m) => $m->to($admin)->replyTo($msg->email)->subject('Ново съобщение от сайта - '.$msg->name));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect(lr('contacts'))->with('status', __('shop.contact_sent'));
    }

    public function contacts()
    {
        return view('theme::contacts');
    }
}
