<?php

namespace App\Support;

use App\Models\DeliveryZone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Адрес -> точка на картата (OpenStreetMap Nominatim, от сървъра, с кеш 30 дни)
 * и зоната за доставка по разстояние от кухнята. Зоните са кръгове: radius_km.
 */
class Geo
{
    /** Точката на кухнята: [lat, lng]. */
    public static function kitchen(): array
    {
        return [(float) setting('shop.kitchen_lat', 42.6977), (float) setting('shop.kitchen_lng', 23.3219)];
    }

    /** Има ли поне една зона с радиус - тогава картата и проверката работят. */
    public static function enabled(): bool
    {
        return DeliveryZone::where('is_active', true)->whereNotNull('radius_km')->exists();
    }

    /** @return array{lat: float, lng: float, label: string}|null */
    public static function geocode(string $address): ?array
    {
        $address = trim(preg_replace('/\s+/u', ' ', $address));
        if (mb_strlen($address) < 4) {
            return null;
        }
        $city = trim((string) setting('shop.city', 'София'));
        $queries = array_values(array_unique(array_filter([
            $city !== '' && ! str_contains(mb_strtolower($address), mb_strtolower($city)) ? $address.', '.$city : null,
            $address,
        ])));

        foreach ($queries as $q) {
            $key = 'geo:'.md5(mb_strtolower($q));
            $hit = Cache::get($key);
            if ($hit === null) {
                $hit = self::lookup($q);
                // Намерен адрес се помни 30 дни, ненамерен - 1 час; при грешка на услугата не се помни нищо.
                if ($hit !== false) {
                    Cache::put($key, $hit ?: 0, $hit ? now()->addDays(30) : now()->addHour());
                }
            }
            if ($hit) {
                return $hit;
            }
        }

        return null;
    }

    /** Точката на адреса; null - не е намерен; false - услугата не отговори. */
    private static function lookup(string $q): array|false|null
    {
        [$lat, $lng] = self::kitchen();
        try {
            $res = Http::timeout(6)
                ->withHeaders(['User-Agent' => config('site.brand').' delivery check ('.(setting('contact.email') ?: 'info@'.parse_url(config('app.url'), PHP_URL_HOST)).')'])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $q, 'format' => 'jsonv2', 'limit' => 1, 'countrycodes' => 'bg', 'accept-language' => 'bg',
                    'viewbox' => ($lng - 0.6).','.($lat + 0.4).','.($lng + 0.6).','.($lat - 0.4),
                ]);
            if (! $res->successful()) {
                return false;
            }
            $row = $res->json()[0] ?? null;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        return $row ? ['lat' => (float) $row['lat'], 'lng' => (float) $row['lon'], 'label' => (string) ($row['display_name'] ?? $q)] : null;
    }

    /** Разстояние по права линия в км. */
    public static function km(float $lat, float $lng): float
    {
        [$klat, $klng] = self::kitchen();
        $r = 6371.0;
        $dLat = deg2rad($lat - $klat);
        $dLng = deg2rad($lng - $klng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($klat)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;

        return round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)), 1);
    }

    /** Най-близката зона, в чийто кръг попада разстоянието; null - извън зоните. */
    public static function zoneForKm(float $km): ?DeliveryZone
    {
        return DeliveryZone::where('is_active', true)->whereNotNull('radius_km')->orderBy('radius_km')->get()
            ->first(fn ($z) => $km <= (float) $z->radius_km);
    }

    /**
     * Проверка на адрес: found (намерен ли е), zone, km, lat, lng.
     *
     * @return array{found: bool, zone: ?DeliveryZone, km: ?float, lat: ?float, lng: ?float}
     */
    public static function check(string $address): array
    {
        $point = self::geocode($address);
        if (! $point) {
            return ['found' => false, 'zone' => null, 'km' => null, 'lat' => null, 'lng' => null];
        }
        $km = self::km($point['lat'], $point['lng']);

        return ['found' => true, 'zone' => self::zoneForKm($km), 'km' => $km, 'lat' => $point['lat'], 'lng' => $point['lng']];
    }
}
