<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Демо продукти, категории, зони и код за отстъпка. Пуска се отново без дублиране.
 * Снимките се свалят преди това в storage/app/public/demo/<unsplash id>.jpg (deploy/run).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $data = require __DIR__.'/data/demo.php';

        foreach ($data['categories'] as $i => [$slug, $name]) {
            Category::updateOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => $i + 1, 'is_active' => true]);
        }
        $cats = Category::pluck('id', 'slug');

        // Снимките отиват в папка по дата: products/ГГГГ/ММ/ДД.
        $dir = 'products/'.now()->format('Y/m/d');
        $disk = Storage::disk('public');

        foreach ($data['products'] as $i => $p) {
            [$slug, $cat, $price, $old, $pieces, $smin, $smax, $diets, $allergens, $featured, $new, $images, $name, $short, $descBg, $descEn] = $p;
            $product = Product::updateOrCreate(['slug' => $slug], [
                'category_id' => $cats[$cat] ?? null,
                'name' => $name, 'short' => $short,
                'description' => ['bg' => $descBg, 'en' => $descEn],
                'price_cents' => $price, 'compare_at_cents' => $old,
                'pieces' => $pieces, 'serves_min' => $smin, 'serves_max' => $smax,
                'diets' => $diets, 'allergens' => $allergens,
                'is_featured' => $featured, 'is_new' => $new, 'is_active' => true,
                'min_qty' => $slug === 'obyad-v-kutiya' ? 5 : 1,
                'lead_hours' => 24, 'sort_order' => $i + 1,
            ]);

            if ($product->images()->exists()) {
                continue;
            }
            foreach ($images as $n => $id) {
                $src = "demo/$id.jpg";
                if (! $disk->exists($src)) {
                    continue;
                }
                $path = "$dir/$slug-".($n + 1).'.jpg';
                $disk->copy($src, $path);
                $product->images()->create(['path' => $path, 'sort_order' => $n, 'credit' => "Unsplash $id"]);
            }
        }

        foreach ($data['zones'] as $i => [$name, $fee, $free, $min]) {
            DeliveryZone::updateOrCreate(['sort_order' => $i + 1], ['name' => $name, 'fee_cents' => $fee, 'free_from_cents' => $free, 'min_order_cents' => $min, 'is_active' => true]);
        }

        // Задължителните страници - с празен текст, който се попълва в админ панела.
        $todo = ['bg' => 'Текстът предстои.', 'en' => 'This text is coming soon.'];
        $drafts = require __DIR__.'/data/pages.php';
        foreach ([
            ['about', 'За нас', 'About us'], ['delivery', 'Доставка и плащане', 'Delivery and payment'], ['terms', 'Общи условия', 'Terms and conditions'],
            ['privacy', 'Поверителност', 'Privacy policy'], ['cookies', 'Бисквитки', 'Cookies'], ['accessibility', 'Достъпност', 'Accessibility'],
            ['ai', 'Изкуствен интелект на сайта', 'AI on this site'],
        ] as $i => [$slug, $bg, $en]) {
            $page = \App\Models\Page::firstOrCreate(['slug' => $slug], ['title' => ['bg' => $bg, 'en' => $en], 'body' => $todo, 'sort_order' => $i + 1]);
            // Черновата замества само празния текст - редактирана страница не се пипа.
            if (($page->body['bg'] ?? '') === $todo['bg'] && isset($drafts[$slug])) {
                $page->update(['body' => ['bg' => $drafts[$slug]]]);
            }
        }

        $this->call(PageTranslationsSeeder::class);

        Coupon::firstOrCreate(['code' => 'PIRSHESTVO10'], ['type' => 'percent', 'value' => 10, 'first_order_only' => true, 'note' => 'Демо: 10% за първа поръчка']);
        Coupon::firstOrCreate(['code' => 'DOSTAVKA'], ['type' => 'delivery', 'value' => 0, 'min_order_cents' => 8000, 'note' => 'Демо: безплатна доставка над 80 €']);
    }
}
