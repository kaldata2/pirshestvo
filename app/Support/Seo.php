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
            'name' => brand(), 'alternateName' => array_values(array_diff([config('site.brand'), 'Pirshestvo'], [brand()])), 'url' => url('/'),
            'logo' => asset('brand/mail-logo.png'), 'image' => asset('og.png'),
            'description' => __('seo.home_desc'), 'slogan' => __('shop.tagline'),
            'servesCuisine' => 'Catering', 'priceRange' => '€€',
            'telephone' => setting('contact.phone'), 'email' => setting('contact.email'),
            'legalName' => setting('company.name'), 'vatID' => setting('company.vat'), 'taxID' => setting('company.eik'),
            'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => LocalText::name(setting('contact.address')) ?: null, 'addressLocality' => self::city(), 'addressCountry' => 'BG']),
            'geo' => setting('shop.kitchen_lat') && setting('shop.kitchen_lng') ? ['@type' => 'GeoCoordinates', 'latitude' => (float) setting('shop.kitchen_lat'), 'longitude' => (float) setting('shop.kitchen_lng')] : null,
            'areaServed' => ['@type' => 'City', 'name' => self::city()],
            'hasMenu' => lr('menu'),
            'acceptsReservations' => false,
            'paymentAccepted' => 'Cash, Credit Card, Bank transfer',
            'currenciesAccepted' => config('site.currency.code'),
            'sameAs' => array_values(array_filter([setting('social.facebook'), setting('social.instagram'), setting('social.tiktok'), setting('social.youtube')])) ?: null,
            'aggregateRating' => self::rating(),
        ]);
    }

    /** Градът на езика на страницата (София / Sofia). */
    public static function city(): string
    {
        return LocalText::name((string) setting('shop.city', 'София'));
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
        $site = ['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => url('/').'#site', 'name' => brand(), 'alternateName' => array_values(array_diff([config('site.brand'), 'Pirshestvo', 'pirshestvo.bg'], [brand()])),
            'url' => url('/'), 'inLanguage' => app()->getLocale(), 'publisher' => ['@id' => url('/').'#org']];

        return self::json($org).self::json($site);
    }

    /** Услуга (кетъринг за събития, офис кетъринг) на своя страница. */
    public static function service(string $name, string $description, string $url): string
    {
        return self::json([
            '@context' => 'https://schema.org', '@type' => 'Service', 'serviceType' => 'Catering',
            'name' => $name, 'description' => $description, 'url' => $url,
            'provider' => self::business(), 'areaServed' => ['@type' => 'City', 'name' => self::city()],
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
            'name' => $p->tr('name'), 'description' => self::plain($p->tr('description') ?: $p->tr('short')),
            'sku' => $p->sku ?: (string) $p->id, 'category' => $p->category?->tr('name'),
            'image' => $p->images->map(fn ($i) => asset('storage/'.$i->path))->all() ?: null,
            'brand' => ['@type' => 'Brand', 'name' => brand()],
            'offers' => [
                '@type' => 'Offer', 'url' => lr('product', $p->slug), 'priceCurrency' => config('site.currency.code'),
                'price' => number_format($p->price_cents / 100, 2, '.', ''), 'availability' => 'https://schema.org/InStock',
                'itemCondition' => 'https://schema.org/NewCondition', 'priceValidUntil' => now()->addYear()->endOfYear()->toDateString(),
                'seller' => ['@id' => url('/').'#org'],
            ] + self::offerExtras((int) $p->lead_hours),
        ]));
    }

    /** Готово меню: продукт с цена на човек (цената за предложения брой хора е в описанието). */
    public static function package(\App\Models\Package $p): string
    {
        return self::json(array_filter([
            '@context' => 'https://schema.org', '@type' => 'Product',
            'name' => $p->tr('name'), 'description' => self::plain($p->tr('description') ?: $p->tr('short')),
            'sku' => 'menu-'.$p->id, 'image' => $p->imageUrl(),
            'brand' => ['@type' => 'Brand', 'name' => brand()],
            'offers' => [
                '@type' => 'Offer', 'url' => lr('package', $p->slug), 'priceCurrency' => config('site.currency.code'),
                'price' => number_format($p->price_per_person_cents / 100, 2, '.', ''),
                'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => number_format($p->price_per_person_cents / 100, 2, '.', ''), 'priceCurrency' => config('site.currency.code'), 'unitText' => 'person',
                    'eligibleQuantity' => ['@type' => 'QuantitativeValue', 'minValue' => $p->min_persons, 'maxValue' => $p->max_persons]],
                'availability' => 'https://schema.org/InStock', 'itemCondition' => 'https://schema.org/NewCondition',
                'priceValidUntil' => now()->addYear()->endOfYear()->toDateString(), 'seller' => ['@id' => url('/').'#org'],
            ] + self::offerExtras((int) $p->lead_hours),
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

    /** Как и за колко се доставя и че храната не се връща - Google ги иска при продукт с цена. */
    private static function offerExtras(int $leadHours): array
    {
        $out = ['hasMerchantReturnPolicy' => ['@type' => 'MerchantReturnPolicy', 'applicableCountry' => 'BG', 'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted']];
        $fee = \App\Models\DeliveryZone::where('is_active', true)->min('fee_cents');
        if ($fee !== null) {
            $days = max(1, (int) ceil(($leadHours ?: (int) setting('shop.lead_hours', 24)) / 24));
            $out['shippingDetails'] = [
                '@type' => 'OfferShippingDetails',
                'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => number_format($fee / 100, 2, '.', ''), 'currency' => config('site.currency.code')],
                'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'BG', 'addressRegion' => 'Sofia'],
                'deliveryTime' => ['@type' => 'ShippingDeliveryTime',
                    'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => $days, 'maxValue' => $days, 'unitCode' => 'DAY'],
                    'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => 1, 'unitCode' => 'DAY']],
            ];
        }

        return $out;
    }

    private static function plain(?string $text): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));

        return $text === '' ? null : $text;
    }

    /**
     * Всички публични адреси за sitemap.xml: ['alts' => [език => адрес], 'lastmod' => дата или null].
     *
     * @return array<int, array{alts: array<string, string>, lastmod: ?string}>
     */
    public static function sitemap(): array
    {
        $langs = array_values(array_intersect(Lang::codes(), array_merge([Lang::default()], (array) setting('site.languages', Lang::codes()))));
        $rows = [];
        $add = function (string $name, mixed $params = [], mixed $changed = null) use (&$rows, $langs) {
            $rows[] = ['alts' => collect($langs)->mapWithKeys(fn ($l) => [$l => lr($name, $params, $l)])->all(), 'lastmod' => $changed ? \Illuminate\Support\Carbon::parse($changed)->toDateString() : null];
        };
        $latest = Product::active()->max('updated_at');
        foreach (['home', 'menu', 'packages', 'events', 'office', 'contacts', 'delivery', 'reviews', 'gallery', 'voucher'] as $r) {
            $add($r, [], in_array($r, ['home', 'menu'], true) ? $latest : null);
        }
        Category::where('is_active', true)->orderBy('sort_order')->get(['slug', 'updated_at'])->each(fn ($m) => $add('category', $m->slug, $m->updated_at));
        Product::active()->orderBy('sort_order')->get(['slug', 'updated_at'])->each(fn ($m) => $add('product', $m->slug, $m->updated_at));
        \App\Models\Package::active()->orderBy('sort_order')->get(['slug', 'updated_at'])->each(fn ($m) => $add('package', $m->slug, $m->updated_at));
        \App\Models\Page::where('is_active', true)->get(['slug', 'updated_at'])->each(fn ($m) => $add('page', $m->slug, $m->updated_at));
        \App\Models\GalleryAlbum::active()->get(['slug', 'updated_at'])->each(fn ($m) => $add('album', $m->slug, $m->updated_at));

        return $rows;
    }
}
