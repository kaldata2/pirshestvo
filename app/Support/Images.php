<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Качените снимки се смаляват до 1600 px и стават WebP. */
class Images
{
    public static function optimize(?string $path, int $max = 1600): ?string
    {
        if (! $path || str_ends_with(strtolower($path), '.webp') || ! function_exists('imagewebp')) {
            return $path;
        }
        try {
            $disk = Storage::disk('public');
            if (! $disk->exists($path)) {
                return $path;
            }
            $src = @imagecreatefromstring($disk->get($path));
            if (! $src) {
                return $path;
            }
            [$w, $h] = [imagesx($src), imagesy($src)];
            if (max($w, $h) > $max) {
                $ratio = $max / max($w, $h);
                $dst = imagescale($src, (int) round($w * $ratio), (int) round($h * $ratio), IMG_BICUBIC);
                $src = $dst ?: $src;
            }
            imagepalettetotruecolor($src);
            imagealphablending($src, true);
            imagesavealpha($src, true);
            $new = preg_replace('/\.[a-z0-9]+$/i', '', $path).'.webp';
            ob_start();
            imagewebp($src, null, 82);
            $disk->put($new, ob_get_clean());
            $disk->delete($path);

            return $new;
        } catch (\Throwable $e) {
            report($e);

            return $path;
        }
    }
}
