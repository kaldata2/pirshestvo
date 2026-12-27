<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        return $this->listing($request, null);
    }

    public function category(Request $request, Category $category)
    {
        abort_unless($category->is_active, 404);

        return $this->listing($request, $category);
    }

    private function listing(Request $request, ?Category $category)
    {
        $diets = array_values(array_unique(array_intersect(array_filter((array) $request->query('diet', []), 'is_string'), config('site.diets'))));
        $sort = in_array($request->query('sort'), ['price_asc', 'price_desc', 'new'], true) ? $request->query('sort') : null; // масив или друго -> без подредба

        $products = Product::active()->with(['images', 'category'])
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($diets, fn ($q) => $q->where(function ($q) use ($diets) {
                foreach ($diets as $d) {
                    $q->whereJsonContains('diets', $d);
                }
            }))
            ->when($sort === 'price_asc', fn ($q) => $q->orderBy('price_cents'))
            ->when($sort === 'price_desc', fn ($q) => $q->orderByDesc('price_cents'))
            ->when($sort === 'new', fn ($q) => $q->orderByDesc('is_new')->orderByDesc('id'))
            ->orderBy('sort_order')
            ->get();

        return view('theme::menu', [
            'category' => $category,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'products' => $products,
            'diets' => $diets,
            'sort' => $sort,
            // Готовите менюта горе в общото меню, без филтри.
            'packages' => ! $category && ! $diets ? \App\Models\Package::withAll()->active()->orderBy('sort_order')->take(3)->get() : collect(),
        ]);
    }

    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);
        $product->load(['images', 'category']);

        return view('theme::product', [
            'product' => $product,
            'related' => Product::active()->with('images')->where('category_id', $product->category_id)->whereKeyNot($product->id)->inRandomOrder()->take(4)->get(),
        ]);
    }
}
