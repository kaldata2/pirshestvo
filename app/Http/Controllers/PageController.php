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
        ]);
    }

    public function office()
    {
        return view('theme::office', [
            'products' => Product::active()->with('images')->whereHas('category', fn ($q) => $q->where('slug', 'ofis'))->orderBy('sort_order')->get(),
        ]);
    }

    public function contacts()
    {
        return view('theme::contacts');
    }
}
