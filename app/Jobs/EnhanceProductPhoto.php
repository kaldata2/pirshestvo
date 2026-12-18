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

    /**
     * Указанията към модела. Храната остава същата (честно към клиента), сменя се всичко около нея -
     * масата, покривката, фонът, светлината - така, че да изглежда като снимка от професионален фотограф.
     */
    public const PROMPTS = [
        'retouch' => 'Professional food photographer retouch of this catering photo, as if shot for a premium stock photo library. Fix exposure, white balance and contrast; make colours rich, natural and appetising; add soft, flattering light with gentle highlights on the food; sharpen the food slightly; clean crumbs, smudges and stains from the plate, board and table. Straighten and tidy the frame. Keep the food, the dish or platter, the portion, the arrangement and the garnish exactly the same - do not add, remove or change anything edible. Photorealistic, high-end editorial look, no text, no logos, no watermark, no people, no hands.',
        'studio' => 'Turn this photo into a high-end, stock-quality catering photograph, as if shot by a professional food photographer for a luxury catering company. Keep the food itself EXACTLY the same: same pieces, same ingredients, same quantity, same arrangement, same colours and garnish, and keep it on the same plate, board or platter - do not add, remove or redesign anything edible. Everything around the food may change: replace the table, tablecloth, tray and background with an elegant styled set - for example a dark emerald or charcoal linen tablecloth, a dark marble or slate surface, or a warm wooden table - with a few tasteful, softly blurred props such as fresh herbs, a linen napkin, a glass of wine or sparkling water and subtle warm gold accents. Soft natural side light from a window, gentle shadows, shallow depth of field with the food in crisp focus, rich appetising colours, clean and uncluttered. Choose a flattering camera angle close to the original (three-quarter view or slightly from above). Photorealistic, premium editorial food photography, no text, no logos, no watermark, no people, no hands.',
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
            $prompt = (self::PROMPTS[$this->mode] ?? self::PROMPTS['retouch']).($name !== '' ? ' The dish is: '.$image->product->tr('name', 'en').'.' : '');
            $out = Ai::editImage($prompt, ob_get_clean(), 'image/jpeg');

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
