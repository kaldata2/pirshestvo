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
        'studio' => 'Turn this photo into a high-end, stock-quality catering photograph, as if shot by a professional food photographer for a luxury catering company. Keep the food itself EXACTLY the same: same pieces, same ingredients, same quantity, same arrangement, same colours and garnish, and keep it on the same plate, board or platter - do not add, remove or redesign anything edible. Everything around the food may change: replace the table, tablecloth, tray and background with this styled set: {set}. Soft natural light, gentle shadows, shallow depth of field with the food in crisp focus, rich appetising colours, clean and uncluttered. Choose a flattering camera angle close to the original (three-quarter view or slightly from above). Photorealistic, premium editorial food photography, no text, no logos, no watermark, no people, no hands.',
    ];

    /**
     * Обстановки за студийните снимки - всяка снимка получава различна, за да не изглеждат всички еднакво.
     * Изборът е случаен при всяко натискане, а при няколко снимки наведнъж се редуват без повторение.
     */
    public const SETS = [
        'a dark emerald green linen tablecloth with a folded cream napkin, sprigs of fresh rosemary and a softly blurred glass of white wine',
        'a polished white Carrara marble surface with a few scattered fresh herbs and a blurred champagne flute in the background',
        'a rustic warm oak wooden table with a natural linen runner, a small bowl of olives and warm late-afternoon light',
        'a charcoal slate board on a dark stone table with moody low-key lighting and a softly blurred candle',
        'a crisp white tablecloth at an elegant wedding table with blurred crystal glasses, small white flowers and warm bokeh lights',
        'a light beige travertine stone counter with soft bright morning daylight, fresh lemons and basil leaves nearby',
        'a deep navy blue velvet-textured tablecloth with brass cutlery and subtle warm gold accents',
        'a pale sage green ceramic-tiled surface with a woven rattan placemat and fresh greenery, airy Mediterranean style',
        'a terracotta-coloured linen tablecloth with a rustic clay jug and dried wheat, warm cosy autumn atmosphere',
        'a black matte table with a single dramatic side light, fine-dining restaurant style and a blurred bottle of red wine',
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
            $prompt = str_replace('{set}', self::pickSet($image), self::PROMPTS[$this->mode] ?? self::PROMPTS['retouch']).($name !== '' ? ' The dish is: '.$image->product->tr('name', 'en').'.' : '');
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

    /** Обстановка, различна от тази на другите снимки на същия продукт (помни се в кеша за 30 дни). */
    private static function pickSet(ProductImage $image): string
    {
        $key = 'photo-sets:'.$image->product_id;
        $used = (array) \Illuminate\Support\Facades\Cache::get($key, []);
        $free = array_values(array_diff(array_keys(self::SETS), $used));
        $i = $free ? $free[array_rand($free)] : array_rand(self::SETS);
        \Illuminate\Support\Facades\Cache::put($key, array_slice([...$used, $i], -6), now()->addDays(30));

        return self::SETS[$i];
    }
}
