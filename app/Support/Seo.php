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

    /** Фирмата като заведение за кетъринг; данните идват от настройките. */
    public static function business(): array
    {
        return array_filter([
            '@type' => ['FoodEstablishment', 'LocalBusiness'], '@id' => url('/').'#org',
            'name' => config('site.brand'), 'alternateName' => 'Pirshestvo', 'url' => url('/'),
            'logo' => asset('brand/mail-logo.png'), 'image' => asset('og.png'),
            'description' => __('seo.home_desc'), 'slogan' => __('shop.tagline'),
            'servesCuisine' => 'Catering', 'priceRange' => '€€',
            'telephone' => setting('contact.phone'), 'email' => setting('contact.email'),
            'legalName' => setting('company.name'), 'vatID' => setting('company.vat'), 'taxID' => setting('company.eik'),
            'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => setting('contact.address'), 'addressLocality' => 'София', 'addressCountry' => 'BG']),
            'areaServed' => ['@type' => 'City', 'name' => 'София'],
            'hasMenu' => lr('menu'),
            'acceptsReservations' => false,
            'paymentAccepted' => 'Cash, Credit Card, Bank transfer',
            'currenciesAccepted' => config('site.currency.code'),
            'sameAs' => array_values(array_filter([setting('social.facebook'), setting('social.instagram'), setting('social.tiktok'), setting('social.youtube')])) ?: null,
            'aggregateRating' => self::rating(),
        ]);
    }

    /** Средна оценка от одобрените отзиви (само ако има истински отзиви). */
    public static function rating(): ?array
    {
        try {
            $s = \App\Http\Controllers\ExtraController::reviewStats();
        } catch (\Throwable) {
            return null;
        }

        return $s['count'] ? ['@type' => 'AggregateRating', 'ratingValue' => $s['avg'], 'reviewCount' => $s['count'], 'bestRating' => 5, 'worstRating' => 1] : null;
    }

    /** Отзивите на страницата като Review към фирмата. */
    public static function reviews(iterable $reviews): string
    {
        $items = [];
        foreach ($reviews as $r) {
            $items[] = ['@type' => 'Review', 'author' => ['@type' => 'Person', 'name' => $r->name], 'datePublished' => $r->created_at?->toDateString(),
                'reviewBody' => $r->text, 'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $r->rating, 'bestRating' => 5]];
        }
        if (! $items) {
            return '';
        }

        return self::json(['@context' => 'https://schema.org'] + self::business() + ['review' => $items]);
    }

    /** Албум от галерията като ImageGallery. */
    public static function gallery(\App\Models\GalleryAlbum $album): string
    {
        return self::json(array_filter([
            '@context' => 'https://schema.org', '@type' => 'ImageGallery', 'name' => $album->tr('title'), 'url' => lr('album', $album->slug),
            'description' => $album->tr('description') ?: null, 'dateCreated' => $album->event_date?->toDateString(),
            'image' => $album->photos->map(fn ($p) => ['@type' => 'ImageObject', 'contentUrl' => asset('storage/'.$p->path), 'caption' => $p->tr('alt') ?: $album->tr('title')])->all(),
            'author' => ['@id' => url('/').'#org'],
        ]));
    }

    public static function organization(): string
    {
        $org = ['@context' => 'https://schema.org'] + self::business();
        $site = ['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => url('/').'#site', 'name' => config('site.brand'), 'alternateName' => ['Pirshestvo', 'pirshestvo.bg'],
            'url' => url('/'), 'inLanguage' => app()->getLocale(), 'publisher' => ['@id' => url('/').'#org']];

        return self::json($org).self::json($site);
    }

    /** Услуга (кетъринг за събития, офис кетъринг) на своя страница. */
    public static function service(string $name, string $description, string $url): string
    {
        return self::json([
            '@context' => 'https://schema.org', '@type' => 'Service', 'serviceType' => 'Catering',
            'name' => $name, 'description' => $description, 'url' => $url,
            'provider' => self::business(), 'areaServed' => ['@type' => 'City', 'name' => 'София'],
            'availableLanguage' => Lang::codes(),
        ]);
    }

    public static function contactPage(): string
    {
        return self::json(['@context' => 'https://schema.org', '@type' => 'ContactPage', 'url' => lr('contacts'), 'name' => __('seo.contacts_title'), 'mainEntity' => self::business()]);
    }

    /** Списък с продуктите на страницата на менюто или на категория. */
    public static function itemList(iterable $products): string
    {
        $items = [];
        foreach ($products as $p) {
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'url' => lr('product', $p->slug), 'name' => $p->tr('name')];
        }

        return $items ? self::json(['@context' => 'https://schema.org', '@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items]) : '';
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
                'itemCondition' => 'https://schema.org/NewCondition', 'priceValidUntil' => now()->addYear()->endOfYear()->toDateString(),
                'seller' => ['@id' => url('/').'#org'],
            ],
        ]));
    }

    /** Готово меню: продукт с цена на човек (цената за предложения брой хора е в описанието). */
    public static function package(\App\Models\Package $p): string
    {
        return self::json(array_filter([
            '@context' => 'https://schema.org', '@type' => 'Product',
            'name' => $p->tr('name'), 'description' => $p->tr('description') ?: $p->tr('short'),
            'sku' => 'menu-'.$p->id, 'image' => $p->imageUrl(),
            'brand' => ['@type' => 'Brand', 'name' => config('site.brand')],
            'offers' => [
                '@type' => 'Offer', 'url' => lr('package', $p->slug), 'priceCurrency' => config('site.currency.code'),
                'price' => number_format($p->price_per_person_cents / 100, 2, '.', ''),
                'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => number_format($p->price_per_person_cents / 100, 2, '.', ''), 'priceCurrency' => config('site.currency.code'), 'unitText' => 'person',
                    'eligibleQuantity' => ['@type' => 'QuantitativeValue', 'minValue' => $p->min_persons, 'maxValue' => $p->max_persons]],
                'availability' => 'https://schema.org/InStock', 'itemCondition' => 'https://schema.org/NewCondition',
                'priceValidUntil' => now()->addYear()->endOfYear()->toDateString(), 'seller' => ['@id' => url('/').'#org'],
            ],
        ]));
    }

    public static function packageList(iterable $packages): string
    {
        $items = [];
        foreach ($packages as $p) {
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'url' => lr('package', $p->slug), 'name' => $p->tr('name')];
        }

        return $items ? self::json(['@context' => 'https://schema.org', '@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items]) : '';
    }

    /** Всички публични адреси за sitemap.xml: [адрес на основния език => [език => адрес]]. */
    public static function sitemap(): array
    {
        $langs = array_values(array_intersect(Lang::codes(), array_merge([Lang::default()], (array) setting('site.languages', Lang::codes()))));
        $rows = [];
        $add = function (string $name, mixed $params = []) use (&$rows, $langs) {
            $rows[] = collect($langs)->mapWithKeys(fn ($l) => [$l => lr($name, $params, $l)])->all();
        };
        foreach (['home', 'menu', 'packages', 'events', 'office', 'contacts', 'delivery', 'reviews', 'gallery', 'voucher'] as $r) {
            $add($r);
        }
        Category::where('is_active', true)->orderBy('sort_order')->pluck('slug')->each(fn ($s) => $add('category', $s));
        Product::active()->orderBy('sort_order')->pluck('slug')->each(fn ($s) => $add('product', $s));
        \App\Models\Package::active()->orderBy('sort_order')->pluck('slug')->each(fn ($s) => $add('package', $s));
        \App\Models\Page::where('is_active', true)->pluck('slug')->each(fn ($s) => $add('page', $s));
        \App\Models\GalleryAlbum::active()->pluck('slug')->each(fn ($s) => $add('album', $s));

        return $rows;
    }
}
