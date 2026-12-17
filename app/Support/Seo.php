<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;

/** schema.org данни (JSON-LD) за страниците. */
class Seo
{
    public static function json(array $data): string
    {
        return '<script type="application/ld+json">'.json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG).'</script>';
    }

    public static function organization(): string
    {
        $org = array_filter([
            '@context' => 'https://schema.org', '@type' => 'FoodEstablishment', '@id' => url('/').'#org',
            'name' => config('site.brand'), 'url' => url('/'), 'logo' => asset('og.png'), 'image' => asset('og.png'),
            'servesCuisine' => 'Catering',
            'telephone' => setting('contact.phone'), 'email' => setting('contact.email'),
            'legalName' => setting('company.name'), 'vatID' => setting('company.vat'), 'taxID' => setting('company.eik'),
            'address' => setting('contact.address') ? ['@type' => 'PostalAddress', 'streetAddress' => setting('contact.address'), 'addressCountry' => 'BG'] : null,
        ]);
        $site = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => config('site.brand'), 'url' => url('/'), 'inLanguage' => app()->getLocale()];

        return self::json($org).self::json($site);
    }

    /** @param array<int, array{0: string, 1: string}> $items [име, адрес] */
    public static function breadcrumbs(array $items): string
    {
        return self::json(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => collect($items)->values()->map(fn ($i, $n) => [
            '@type' => 'ListItem', 'position' => $n + 1, 'name' => $i[0], 'item' => $i[1],
        ])->all()]);
    }

    public static function product(Product $p): string
    {
        return self::json(array_filter([
            '@context' => 'https://schema.org', '@type' => 'Product',
            'name' => $p->tr('name'), 'description' => $p->tr('description') ?: $p->tr('short'),
            'sku' => $p->sku ?: (string) $p->id, 'category' => $p->category?->tr('name'),
            'image' => $p->images->map(fn ($i) => asset('storage/'.$i->path))->all() ?: null,
            'brand' => ['@type' => 'Brand', 'name' => config('site.brand')],
            'offers' => [
                '@type' => 'Offer', 'url' => lr('product', $p->slug), 'priceCurrency' => config('site.currency.code'),
                'price' => number_format($p->price_cents / 100, 2, '.', ''), 'availability' => 'https://schema.org/InStock',
            ],
        ]));
    }

    /** Всички публични адреси за sitemap.xml: [адрес на основния език => [език => адрес]]. */
    public static function sitemap(): array
    {
        $langs = array_values(array_intersect(Lang::codes(), array_merge([Lang::default()], (array) setting('site.languages', Lang::codes()))));
        $rows = [];
        $add = function (string $name, mixed $params = []) use (&$rows, $langs) {
            $rows[] = collect($langs)->mapWithKeys(fn ($l) => [$l => lr($name, $params, $l)])->all();
        };
        foreach (['home', 'menu', 'events', 'office', 'contacts'] as $r) {
            $add($r);
        }
        Category::where('is_active', true)->orderBy('sort_order')->pluck('slug')->each(fn ($s) => $add('category', $s));
        Product::active()->orderBy('sort_order')->pluck('slug')->each(fn ($s) => $add('product', $s));
        \App\Models\Page::where('is_active', true)->pluck('slug')->each(fn ($s) => $add('page', $s));

        return $rows;
    }
}
