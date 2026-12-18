<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Картинка за споделяне (Facebook, Viber, WhatsApp, LinkedIn, X): JPEG 1200x630.
 * WebP не се чете навсякъде, затова от снимката се прави JPEG веднъж и се пази в og/<същата папка по дата>.
 */
class ShareImage
{
    public const W = 1200;

    public const H = 630;

    /** Адрес на снимката за споделяне; без снимка - общата картинка на сайта. */
    public static function url(?string $urlOrPath): string
    {
        $path = self::storagePath($urlOrPath);
        if (! $path) {
            return asset('og.png');
        }
        $target = 'og/'.preg_replace('/\.[a-z0-9]+$/i', '', $path).'.jpg';
        $disk = Storage::disk('public');
        if (! $disk->exists($target)) {
            try {
                if (! self::make($disk->path($path), $disk->path($target))) {
                    return asset('storage/'.$path);
                }
            } catch (\Throwable $e) {
                report($e);

                return asset('storage/'.$path);
            }
        }

        return asset('storage/'.$target);
    }

    private static function storagePath(?string $v): ?string
    {
        if (! $v) {
            return null;
        }
        $base = asset('storage').'/';
        $p = str_starts_with($v, $base) ? substr($v, strlen($base)) : (str_starts_with($v, 'http') ? null : ltrim($v, '/'));

        return $p && ! str_contains($p, '..') && Storage::disk('public')->exists($p) ? $p : null;
    }

    /** Изрязва по средата до 1200x630 (като object-fit: cover) и записва JPEG. */
    private static function make(string $src, string $dst): bool
    {
        if (! function_exists('imagecreatetruecolor')) {
            return false;
        }
        $data = @file_get_contents($src);
        $img = $data !== false ? @imagecreatefromstring($data) : false;
        if (! $img) {
            return false;
        }
        [$w, $h] = [imagesx($img), imagesy($img)];
        $scale = max(self::W / $w, self::H / $h);
        $cw = (int) round(self::W / $scale);
        $ch = (int) round(self::H / $scale);
        $out = imagecreatetruecolor(self::W, self::H);
        imagecopyresampled($out, $img, 0, 0, (int) (($w - $cw) / 2), (int) (($h - $ch) / 2), self::W, self::H, $cw, $ch);
        @mkdir(dirname($dst), 0755, true);
        $ok = imagejpeg($out, $dst, 84);
        imagedestroy($img);
        imagedestroy($out);

        return $ok;
    }
}
