<?php

namespace App\Jobs;

use App\Models\ProductImage;
use App\Models\User;
use App\Support\Ai;
use App\Support\Images;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Подобрява снимка на продукт с изкуствен интелект (както в eMenu). Оригиналът се пази и може да се върне. */
class EnhanceProductPhoto implements ShouldQueue
{
    use Queueable;

    public int $timeout = 280;

    public int $tries = 1;

    public const PROMPTS = [
        'retouch' => 'Retouch this food photo the way a professional food photographer would: correct exposure and white balance, natural appetizing colours, soft highlights, gentle sharpening, and clean small stains or crumbs on the plate rim. Keep the dish, plate, portion, ingredients, garnish, background and composition exactly the same. Do not add, remove or change any food. Photorealistic, no text, no watermark.',
        'studio' => 'Make this a professional catering menu photo of the SAME food. Keep the food and the plate or platter identical: same ingredients, portion size, arrangement, colours and garnish - do not add or remove anything edible. Replace only the distracting or messy surroundings with a clean, elegant setting (for example dark slate or a neutral linen tablecloth) with soft natural window light and a gently blurred background; keep a similar camera angle. Photorealistic, no people, no hands, no text, no logos, no watermark.',
    ];

    public function __construct(public int $imageId, public string $mode, public ?int $userId = null)
    {
    }

    public function handle(): void
    {
        $image = ProductImage::with('product')->find($this->imageId);
        if (! $image) {
            return;
        }
        $disk = Storage::disk('public');
        $user = $this->userId ? User::find($this->userId) : null;
        $name = $image->product?->tr('name', 'bg') ?? '';
        try {
            // Винаги се тръгва от оригинала, за да не се трупат редакции една върху друга.
            $source = $image->original_path && $disk->exists($image->original_path) ? $image->original_path : $image->path;
            $img = @imagecreatefromstring($disk->get($source));
            if (! $img) {
                throw new \RuntimeException('Снимката не се чете.');
            }
            ob_start();
            imagejpeg($img, null, 92);
            $out = Ai::editImage(self::PROMPTS[$this->mode] ?? self::PROMPTS['retouch'], ob_get_clean(), 'image/jpeg');

            $new = 'products/'.now()->format('Y/m/d').'/ai-'.Str::lower(Str::random(16)).'.jpg';
            $disk->put($new, $out);
            $new = Images::optimize($new);
            $old = $image->path;
            $image->original_path ??= $source;
            $image->path = $new;
            $image->saveQuietly();
            if ($old !== $image->original_path) {
                $disk->delete($old);
            }
            $user && Notification::make()->success()->title('Снимката е подобрена: '.$name)
                ->body('Отворете продукта, за да я видите. Оригиналът е запазен и може да се върне.')->sendToDatabase($user);
        } catch (\Throwable $e) {
            report($e);
            $user && Notification::make()->danger()->title('Снимката не се подобри: '.$name)->body(mb_substr($e->getMessage(), 0, 200))->sendToDatabase($user);
        }
    }
}
