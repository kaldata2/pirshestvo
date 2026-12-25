<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\DeliveryZone;
use App\Models\GalleryAlbum;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Примерни данни САМО за обиколката в GitHub Actions (site-walk.yml): продукти със снимки,
 * готови менюта, отзиви, галерия, промокод, клиент със запазен адрес и поръчка, администратор
 * и редактор с известен код за двуфакторния вход. Никога не се пуска на живия сайт.
 */
class WalkSeeder extends Seeder
{
    /** Тайната за двуфакторния вход на тестовите хора (base32); кодът се смята в tools/shots. */
    public const TOTP = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    public const PASSWORD = 'Walk-pass-2026!';

    public function run(): void
    {
        abort_if(app()->environment('production'), 403, 'WalkSeeder е само за обиколката в CI.');

        $this->call(DemoSeeder::class);
        $this->call(PackageDemoSeeder::class);

        // Снимки за продуктите без снимка (на CI няма демо снимките от хостинга).
        $disk = Storage::disk('public');
        $colors = [[201, 160, 90], [120, 150, 95], [180, 90, 70], [90, 120, 150], [160, 110, 150]];
        foreach (Product::doesntHave('images')->get() as $i => $p) {
            $path = 'products/'.now()->format('Y/m/d')."/walk-{$p->slug}.jpg";
            $disk->put($path, self::picture(1200, 900, $colors[$i % count($colors)]));
            $p->images()->create(['path' => $path, 'sort_order' => 0]);
        }

        // Галерия с един албум и снимки.
        $album = GalleryAlbum::updateOrCreate(['slug' => 'demo-walk-album'], ['title' => ['bg' => 'Сватба в градината', 'en' => 'Garden wedding'], 'description' => ['bg' => 'Кетъринг за 120 гости.', 'en' => 'Catering for 120 guests.'], 'event_date' => now()->subDays(20), 'is_active' => true]);
        if (! $album->photos()->exists()) {
            foreach ($colors as $n => $c) {
                $path = 'gallery/'.now()->format('Y/m/d')."/walk-$n.jpg";
                $disk->put($path, self::picture(1600, 1067, $c));
                $album->photos()->create(['path' => $path, 'alt' => ['bg' => 'Маса с хапки', 'en' => 'Table with bites'], 'sort_order' => $n]);
            }
        }

        foreach ([['Мария Георгиева', 'Сватба', 5, 'Всичко пристигна навреме, красиво подредено и много вкусно.'], ['Иван Петров', 'Фирмено парти', 4, 'Платата бяха свежи, мини бургерите свършиха първи.']] as [$name, $event, $rating, $text]) {
            Review::firstOrCreate(['name' => $name, 'email' => 'walk@pirshestvo.bg'], ['event' => $event, 'rating' => $rating, 'text' => $text, 'locale' => 'bg', 'is_approved' => true]);
        }

        // Плащане: в брой, банков път и карта (тестов Stripe през stripe-mock), капаро над 100 €.
        Setting::put('pay.card', true);
        Setting::put('pay.stripe_secret', encrypt('sk_test_walk'));
        Setting::put('pay.deposit_from_cents', 10000);
        Setting::put('pay.iban', 'BG80BNBG96611020345678');
        foreach (['company.name' => 'Джу - Р ЕООД', 'company.eik' => '204045094', 'company.address' => '1324 София, ж.к. Люлин, бл. 805', 'contact.email' => 'info@pirshestvo.bg', 'contact.phone' => '+359 895 464 206', 'contact.hours' => "Понеделник - Петък 11:00 - 21:00\nСъбота и неделя 10:00 - 20:00"] as $k => $v) {
            Setting::put($k, $v);
        }
        Setting::put('shop.kitchen_lat', 42.6977);
        Setting::put('shop.kitchen_lng', 23.3219);

        // Администратор, редактор и клиент.
        $people = [['admin@pirshestvo.bg', 'Админ Обиколка', 'admin'], ['editor@pirshestvo.bg', 'Редактор Обиколка', 'editor'], ['client@pirshestvo.bg', 'Клиент Обиколка', 'customer']];
        foreach ($people as [$email, $name, $role]) {
            $u = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => Hash::make(self::PASSWORD)]);
            $u->forceFill(['role' => $role, 'email_verified_at' => now(), 'phone' => '0888123456'])->save();
            if ($role !== 'customer') {
                $u->saveAppAuthenticationSecret(self::TOTP);
            }
        }
        $client = User::where('email', 'client@pirshestvo.bg')->first();
        $zone = DeliveryZone::orderBy('sort_order')->first();
        Address::firstOrCreate(['user_id' => $client->id, 'label' => 'Вкъщи'], ['address' => 'бул. Витоша 10, София', 'details' => 'вход А, ет. 3', 'delivery_zone_id' => $zone?->id, 'is_default' => true]);

        // Неплатена поръчка с карта - за бутона "Платете сега".
        Order::firstOrCreate(['number' => 'WPAY'], ['user_id' => $client->id, 'status' => 'new', 'locale' => 'bg', 'name' => $client->name, 'email' => $client->email,
            'phone' => '0888123456', 'delivery_method' => 'pickup', 'delivery_date' => now()->addDays(5), 'delivery_slot' => '12:00-14:00',
            'subtotal_cents' => 6400, 'total_cents' => 6400, 'payment_method' => 'card']);

        if (! Order::where('user_id', $client->id)->where('number', '!=', 'WPAY')->exists()) {
            $product = Product::orderBy('sort_order')->first();
            $order = Order::create([
                'number' => 'W'.now()->format('ymd').'01', 'user_id' => $client->id, 'status' => 'done', 'locale' => 'bg',
                'name' => $client->name, 'email' => $client->email, 'phone' => '0888123456', 'delivery_method' => 'delivery',
                'delivery_zone_id' => $zone?->id, 'address' => 'бул. Витоша 10, София', 'delivery_date' => now()->subDays(2)->toDateString(), 'delivery_slot' => '12:00-14:00',
                'subtotal_cents' => $product->price_cents, 'discount_cents' => 0, 'delivery_cents' => 0, 'total_cents' => $product->price_cents,
                'payment_method' => 'cash', 'payment_status' => 'paid',
            ]);
            $order->items()->create(['product_id' => $product->id, 'name' => $product->tr('name', 'bg'), 'unit_price_cents' => $product->price_cents, 'qty' => 1, 'total_cents' => $product->price_cents]);
        }
        \App\Support\PageCache::flush();
    }

    /** Прост JPEG с цвят и няколко кръга - достатъчен, за да има снимка навсякъде. */
    private static function picture(int $w, int $h, array $rgb): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, ...$rgb));
        $light = imagecolorallocate($im, min(255, $rgb[0] + 40), min(255, $rgb[1] + 40), min(255, $rgb[2] + 40));
        for ($i = 0; $i < 6; $i++) {
            imagefilledellipse($im, (int) ($w * (0.15 + 0.14 * $i)), (int) ($h * 0.55), (int) ($w * 0.12), (int) ($w * 0.12), $light);
        }
        ob_start();
        imagejpeg($im, null, 82);

        return (string) ob_get_clean();
    }
}
