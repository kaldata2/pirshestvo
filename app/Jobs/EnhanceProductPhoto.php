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
        'studio' => 'Turn this photo into a high-end, stock-quality catering photograph, as if shot by a professional food photographer for a luxury catering company. Keep the food itself EXACTLY the same: same pieces, same ingredients, same quantity, same arrangement, same colours and garnish, and keep it on the same plate, board or platter - do not add, remove or redesign anything edible. Everything around the food may change. This photo is one of a series for the same catering company, so every photo of the series uses exactly the same setting: {set}. Replace the table, tablecloth, tray and background with this setting. Around the food, softly out of focus in the distance, place a small sprig of fresh herbs, a folded linen napkin, a glass of water and discreet golden details, never covering the food. Soft directional side light like from a window on the left, gentle shadows, shallow depth of field with the food in crisp focus, rich appetising colours, clean and uncluttered. Choose a flattering camera angle close to the original (three-quarter view or slightly from above). Photorealistic, premium editorial food photography, no text, no logos, no watermark, no people, no hands.',
    ];

    /**
     * Стил на студийните снимки (като в eMenu): един за целия сайт, за да изглеждат всички продукти като един каталог.
     * Избира се в Настройки > Изкуствен интелект или в прозореца на бутона. Ключ => описание за модела.
     */
    public const STYLES = [
        'green_linen' => ['Тъмнозелена ленена покривка', 'a dark emerald green linen tablecloth with a deep green, softly lit background'],
        'dark_marble' => ['Тъмен мрамор', 'a dark marble tabletop with a dark, softly lit background'],
        'light_marble' => ['Светъл мрамор', 'a light white-grey marble tabletop with a light, airy background'],
        'graphite_linen' => ['Графитена ленена покривка', 'a graphite grey linen tablecloth with a dark grey background'],
        'slate' => ['Тъмен камък (шисти)', 'a dark slate stone surface with a dark charcoal background'],
        'warm_wood' => ['Топло дърво', 'a warm oak wooden table with a warm brown background'],
        'white_wedding' => ['Бяла покривка, празнична маса', 'a crisp white tablecloth on an elegant banquet table with a softly blurred, warm festive background'],
    ];

    public static function style(): string
    {
        $s = (string) setting('ai.photo_style', 'green_linen');

        return isset(self::STYLES[$s]) ? $s : array_key_first(self::STYLES);
    }

    /** @return array<string, string> ключ => име за избор в панела */
    public static function styleOptions(): array
    {
        return array_map(fn ($v) => $v[0], self::STYLES);
    }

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
            $prompt = str_replace('{set}', self::STYLES[self::style()][1], self::PROMPTS[$this->mode] ?? self::PROMPTS['retouch']).($name !== '' ? ' The dish is: '.$image->product->tr('name', 'en').'.' : '');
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
