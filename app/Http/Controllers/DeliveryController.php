<?php

namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Support\Geo;
use Illuminate\Http\Request;

/** Зоните за доставка на карта и проверка на адрес. */
class DeliveryController extends Controller
{
    public function show()
    {
        return view('theme::delivery', [
            'zones' => DeliveryZone::where('is_active', true)->orderBy('sort_order')->get(),
            'map' => self::mapData(),
        ]);
    }

    /** Данните за картата: кухнята и кръговете на зоните. */
    public static function mapData(): ?array
    {
        if (! Geo::enabled()) {
            return null;
        }
        [$lat, $lng] = Geo::kitchen();

        return [
            'center' => [$lat, $lng],
            'zones' => DeliveryZone::where('is_active', true)->whereNotNull('radius_km')->orderByDesc('radius_km')->get()
                ->map(fn ($z) => ['id' => $z->id, 'name' => $z->tr('name'), 'km' => (float) $z->radius_km, 'fee' => money($z->fee_cents)])->values()->all(),
        ];
    }

    public function check(Request $request)
    {
        $data = $request->validate(['address' => 'required|string|min:4|max:255']);
        if (! Geo::enabled()) {
            return response()->json(['ok' => false, 'state' => 'off']);
        }
        $r = Geo::check($data['address']);
        if (! $r['found']) {
            return response()->json(['ok' => false, 'state' => 'not_found', 'message' => __('extra.dz_not_found')]);
        }
        $base = ['lat' => $r['lat'], 'lng' => $r['lng'], 'km' => $r['km']];
        if (! $r['zone']) {
            return response()->json($base + ['ok' => false, 'state' => 'outside', 'message' => __('extra.dz_outside', ['km' => self::km($r['km'])])]);
        }
        $z = $r['zone'];

        return response()->json($base + ['ok' => true, 'state' => 'inside', 'zone' => $z->id,
            'message' => __('extra.dz_inside', ['zone' => $z->tr('name'), 'km' => self::km($r['km']), 'fee' => money($z->fee_cents)])
                .($z->free_from_cents ? ' '.__('extra.dz_free_from', ['sum' => money($z->free_from_cents)]) : ''),
        ]);
    }

    /** 3,4 км - запетая според езика. */
    public static function km(float $km): string
    {
        $dec = config('site.languages.'.app()->getLocale().'.money.decimal', ',');

        return str_replace('.', $dec, (string) round($km, 1));
    }
}
