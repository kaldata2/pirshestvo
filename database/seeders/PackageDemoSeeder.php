<?php

namespace Database\Seeders;

use App\Models\DeliveryZone;
use App\Models\Package;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Демо готови менюта (адрес demo-...) и радиуси на демо зоните. Пуска се отново без дублиране.
 * Преди пускането на сайта демо менютата се изтриват (docs/01-plan.md).
 */
class PackageDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Зоните стават кръгове около кухнята: 5, 12 и 30 км.
        foreach ([1 => 5, 2 => 12, 3 => 30] as $sort => $km) {
            DeliveryZone::where('sort_order', $sort)->whereNull('radius_km')->update(['radius_km' => $km]);
        }

        $id = fn (string $slug) => Product::where('slug', $slug)->value('id');
        $menus = [
            ['demo-menyu-klasik', 2190, 20, 10, true,
                ['bg' => 'Меню Класик', 'en' => 'Classic menu', 'de' => 'Menü Klassik', 'fr' => 'Menu Classique', 'ru' => 'Меню Классик', 'uk' => 'Меню Класик', 'tr' => 'Klasik menü'],
                ['bg' => 'Хапки, плато, салата и десерт - за рожден ден или събиране вкъщи.', 'en' => 'Bites, a platter, salad and dessert - for a birthday or a get-together at home.'],
                [
                    [['bg' => 'Хапки при посрещане', 'en' => 'Welcome bites'], ['bg' => '4 хапки на човек', 'en' => '4 bites per person'], [['kanapeta-asorti', 0, true], ['mini-hapki-shef', 150, false], ['bruschetti-domati', 0, false]]],
                    [['bg' => 'Плато', 'en' => 'Platter'], ['bg' => '150 г на човек', 'en' => '150 g per person'], [['plato-sirena', 0, true], ['plato-kolbasi', 0, false], ['italiansko-plato', 120, false]]],
                    [['bg' => 'Салата', 'en' => 'Salad'], null, [['sezonna-salata', 0, true], ['burata', 180, false]]],
                    [['bg' => 'Десерт', 'en' => 'Dessert'], ['bg' => '2 парчета на човек', 'en' => '2 pieces per person'], [['makaroni-asorti', 0, true], ['mini-tartaleti', 0, false], ['plodovo-plato', 0, false]]],
                ], ['bruschetti-domati', 'plato-sirena']],
            ['demo-firmeno-parti', 2790, 40, 20, true,
                ['bg' => 'Фирмено парти', 'en' => 'Company party', 'de' => 'Firmenfeier', 'fr' => 'Soirée d’entreprise', 'ru' => 'Корпоратив', 'uk' => 'Корпоратив', 'tr' => 'Şirket partisi'],
                ['bg' => 'Шведска маса на крак с мини бургери, плата и сладка маса.', 'en' => 'Standing buffet with mini burgers, platters and a dessert table.'],
                [
                    [['bg' => 'Студени хапки', 'en' => 'Cold bites'], ['bg' => '5 хапки на човек', 'en' => '5 bites per person'], [['mini-hapki-shef', 0, true], ['kanapeta-asorti', 0, false], ['bruschetti-krema-sirene', 0, false]]],
                    [['bg' => 'Топло', 'en' => 'Hot'], ['bg' => '2 на човек', 'en' => '2 per person'], [['mini-burgeri', 0, true], ['mini-sandvichi', 0, false]]],
                    [['bg' => 'Плато', 'en' => 'Platter'], null, [['goliamo-plato', 0, true], ['italiansko-plato', 0, false]]],
                    [['bg' => 'Сладка маса', 'en' => 'Dessert table'], null, [['mini-tartaleti', 0, true], ['makaroni-asorti', 0, false]]],
                    [['bg' => 'Напитка', 'en' => 'Drink'], null, [['domashna-limonada', 0, true]]],
                ], ['mini-burgeri', 'goliamo-plato']],
            ['demo-ofis-obyad', 1390, 15, 8, false,
                ['bg' => 'Обяд в офиса', 'en' => 'Office lunch', 'de' => 'Büro-Mittagessen', 'fr' => 'Déjeuner au bureau', 'ru' => 'Обед в офис', 'uk' => 'Обід в офіс', 'tr' => 'Ofis öğle yemeği'],
                ['bg' => 'Сандвичи, салата и лимонада за екипа.', 'en' => 'Sandwiches, salad and lemonade for the team.'],
                [
                    [['bg' => 'Основно', 'en' => 'Main'], null, [['mini-sandvichi', 0, true], ['obyad-v-kutiya', 0, false]]],
                    [['bg' => 'Салата', 'en' => 'Salad'], null, [['sezonna-salata', 0, true], ['burata', 150, false]]],
                    [['bg' => 'Напитка', 'en' => 'Drink'], null, [['domashna-limonada', 0, true]]],
                ], ['ofis-zakuska']],
        ];

        foreach ($menus as $i => [$slug, $price, $persons, $min, $featured, $name, $short, $slots, $photoFrom]) {
            $pk = Package::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'short' => $short, 'price_per_person_cents' => $price, 'persons' => $persons, 'min_persons' => $min,
                'max_persons' => 300, 'lead_hours' => 48, 'is_featured' => $featured, 'is_active' => true, 'sort_order' => $i + 1,
            ]);
            // Снимка: първата от продуктите в менюто.
            if (! $pk->image) {
                $img = Product::whereIn('slug', $photoFrom)->with('images')->get()->flatMap->images->first()?->path;
                if ($img && Storage::disk('public')->exists($img)) {
                    $pk->update(['image' => $img]);
                }
            }
            if ($pk->slots()->exists()) {
                continue;
            }
            foreach ($slots as $n => [$slotName, $note, $options]) {
                $slot = $pk->slots()->create(['name' => $slotName, 'note' => $note, 'sort_order' => $n]);
                foreach ($options as $m => [$p, $extra, $default]) {
                    if ($pid = $id($p)) {
                        $slot->options()->create(['product_id' => $pid, 'extra_cents' => $extra, 'is_default' => $default, 'sort_order' => $m]);
                    }
                }
            }
        }
    }
}
