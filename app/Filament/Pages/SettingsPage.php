<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Lang;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Всички настройки на една страница: раздел за всяка група, всяка настройка на свой ред
 * (име вляво, поле вдясно, обяснение под полето). Нова настройка = нов ред в groups().
 */
class SettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'settings';

    protected string $view = 'filament.pages.settings';

    public ?array $data = [];

    /** Само за администратор - редакторът не го вижда. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationGroup(): ?string { return 'Сайт и настройки'; }
    public static function getNavigationLabel(): string { return 'Настройки'; }
    public function getTitle(): string { return 'Настройки'; }

    /** Ключ => [етикет, тип, обяснение, по подразбиране, опции] */
    public static function groups(): array
    {
        return [
            'Фирма и контакти' => [
                'company.name' => ['Име на фирмата', 'text', 'За фактури и общите условия.', ''],
                'company.eik' => ['ЕИК', 'text', '', ''],
                'company.vat' => ['ДДС номер', 'text', 'Празно, ако фирмата не е по ДДС.', ''],
                'company.address' => ['Адрес на управление', 'text', '', ''],
                'contact.phone' => ['Телефон', 'text', 'Показва се горе на сайта и в долната част.', ''],
                'contact.email' => ['Имейл', 'text', 'Тук идват известията за нови поръчки и запитвания.', ''],
                'contact.address' => ['Адрес на кухнята', 'text', 'За взимане на място.', ''],
                'contact.hours' => ['Работно време', 'textarea', 'Всеки ред на сайта е на отделен ред. Пример: пон-пет 08:00-20:00 (Enter) съб-нед 09:00-16:00', ''],
                'social.facebook' => ['Facebook страница', 'text', 'Пълен адрес, например https://www.facebook.com/pirshestvo. Празно - иконата не се показва.', ''],
                'social.instagram' => ['Instagram профил', 'text', 'Пълен адрес, например https://www.instagram.com/pirshestvo.bg', ''],
                'social.tiktok' => ['TikTok профил', 'text', '', ''],
                'social.youtube' => ['YouTube канал', 'text', '', ''],
            ],
            'Поръчки и доставка' => [
                'shop.enabled' => ['Онлайн поръчки', 'toggle', 'Изключено: продуктите се виждат, но количката е спряна.', true],
                'shop.min_order_cents' => ['Минимална поръчка', 'money', '', 5000],
                'shop.lead_hours' => ['Поръчка поне толкова часа предварително', 'number', 'Важи, ако продуктът няма собствено време.', 24],
                'shop.slots' => ['Часове за доставка', 'textarea', 'По един на ред, напр. 08:00-10:00.', "08:00-10:00\n10:00-12:00\n12:00-14:00\n14:00-16:00\n16:00-18:00\n18:00-20:00"],
                'shop.closed_days' => ['Почивни дни (без доставка)', 'textarea', 'Дати по една на ред, напр. 25.12.2026.', ''],
                'shop.pickup' => ['Взимане на място', 'toggle', 'Клиентът може да вземе поръчката от кухнята.', true],
                'shop.kitchen_lat' => ['Кухнята на картата - ширина', 'text', 'От Google Maps: десен бутон върху кухнята, първото число (напр. 42.6977). От тази точка се мерят зоните за доставка.', '42.6977'],
                'shop.kitchen_lng' => ['Кухнята на картата - дължина', 'text', 'Второто число (напр. 23.3219).', '23.3219'],
                'shop.city' => ['Град по подразбиране за адресите', 'text', 'Добавя се към адреса при проверката, ако клиентът не е написал град.', 'София'],
            ],
            'Плащания' => [
                'pay.card' => ['Плащане с карта (Stripe)', 'toggle', 'Нужни са тайният ключ и webhook ключът от Stripe по-долу.', false],
                'pay.stripe_secret' => ['Stripe таен ключ', 'secret', 'Започва с rk_live_ или sk_live_ (sk_test_ за проби). Не се показва след запис.', ''],
                'pay.stripe_webhook' => ['Stripe webhook ключ', 'secret', 'Започва с whsec_. Адрес за webhook: https://pirshestvo.bg/stripe/webhook', ''],
                'pay.cash' => ['В брой при доставка', 'toggle', '', true],
                'pay.bank' => ['Банков превод', 'toggle', 'За фирми и големи поръчки.', true],
                'pay.deposit_from_cents' => ['Капаро за поръчки над', 'money', 'При плащане в брой при доставка. 0 = без капаро.', 0],
                'pay.deposit_percent' => ['Размер на капарото (%)', 'number', 'Каква част от сумата се плаща предварително - с карта, ако Stripe е включен, иначе по банков път.', 30],
                'pay.iban' => ['IBAN', 'text', 'Показва се при избран банков превод.', ''],
            ],
            'Маркетинг' => [
                'mkt.free_delivery_cents' => ['Безплатна доставка над', 'money', 'Важи за всички зони. 0 = изключено.', 15000],
                'mkt.newsletter_discount' => ['Отстъпка за абонат на бюлетина (%)', 'number', 'Код за първа поръчка се дава след потвърждение на абонамента. 0 = без отстъпка и без обещание на сайта.', 0],
                'mkt.announcement' => ['Лента с обявление най-горе', 'translated', 'Пример: Безплатна доставка над 150 €. Празно - лентата не се показва.', ''],
                'mkt.upsell' => ['Предложения в количката', 'toggle', 'Показва "Добавете и..." с напитки и десерти.', true],
                'mkt.reviews' => ['Отзиви от клиенти', 'toggle', 'Клиентите оценяват поръчката по имейл след доставката.', true],
            ],
            'Изкуствен интелект' => [
                'ai.anthropic_key' => ['Claude (Anthropic) - ключ', 'secret', 'За описания, състав, алергени и превод на продуктите. От console.anthropic.com > API keys. Започва със sk-ant-.', ''],
                'ai.anthropic_model' => ['Claude - модел', 'text', 'Оставете както е, освен ако не искате друг модел.', 'claude-sonnet-5-5'],
                'ai.openai_key' => ['OpenAI - ключ', 'secret', 'Само за подобряване на снимките (Claude не редактира снимки). От platform.openai.com > API keys. Започва със sk-.', ''],
                'ai.image_model' => ['OpenAI - модел за снимки', 'text', '', 'gpt-image-2'],
                'ai.photo_style' => ['Стил на студийните снимки', 'select', 'Една обстановка за всички продукти, за да изглежда менюто като един каталог. Сменя се и от бутона "Студийни снимки с AI".', 'green_linen', \App\Jobs\EnhanceProductPhoto::styleOptions()],
            ],
            'Статистика' => [
                'analytics.ga_id' => ['Google Analytics - номер на измерването', 'text', 'Започва с G-. Зарежда се само след като посетителят натисне "Приемам" в съобщението за бисквитки. Празно - без статистика и без съобщение.', ''],
                'analytics.meta_pixel' => ['Meta пиксел (Facebook и Instagram реклами) - номер', 'text', 'Само цифри, от Events Manager. Зарежда се само след "Приемам" в съобщението за бисквитки. Праща разглеждане, добавяне в количката, начало на поръчка и покупка.', ''],
                'analytics.gsc' => ['Google Search Console - код за потвърждение', 'text', 'Само ако домейнът не е потвърден с DNS запис: стойността от мета тага google-site-verification.', ''],
            ],
            'Защита от ботове' => [
                'bot.turnstile_site' => ['Cloudflare Turnstile - ключ на сайта', 'text', 'От Cloudflare > Turnstile. Докато двата ключа са празни, формите се пазят само със скрито поле и ограничение на опитите.', ''],
                'bot.turnstile_secret' => ['Cloudflare Turnstile - таен ключ', 'secret', 'Не се показва след запис.', ''],
            ],
            'Вид на сайта' => [
                'site.theme_mode' => ['Тема по подразбиране', 'select', 'Всеки посетител може да смени темата от бутона до езика; изборът му се помни.', 'dark', ['dark' => 'Тъмна', 'light' => 'Светла', 'auto' => 'Като устройството']],
                'site.hero_image' => ['Голямата снимка на началната страница', 'image', 'Най-добре изправена снимка (4:5), поне 1200 px широка - красиво подредена маса.', null],
                'site.theme' => ['Дизайн', 'select', 'Нов дизайн се добавя като папка в resources/views/themes.', 'default', config('site.themes')],
                'site.languages' => ['Езици на сайта', 'languages', 'Изключен език не се показва на посетителите, но преводите се пазят.', array_keys(config('site.languages'))],
                'site.indexing' => ['Сайтът се показва в Google', 'toggle', 'Включете при пускането. Докато е изключено, търсачките не го индексират.', false],
            ],
        ];
    }

    public function mount(): void
    {
        $data = [];
        foreach (self::groups() as $fields) {
            foreach ($fields as $key => $def) {
                $value = Setting::get($key, $def[3]);
                if ($def[1] === 'secret') {
                    $value = '';
                }
                if ($def[1] === 'money') {
                    $value = rtrim(rtrim(number_format(((int) $value) / 100, 2, ',', ''), '0'), ',');
                }
                data_set($data, self::field($key), $value);
            }
        }
        $this->form->fill($data);
    }

    public static function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    public function form(Schema $schema): Schema
    {
        $tabs = [];
        foreach (self::groups() as $group => $fields) {
            $inputs = [];
            foreach ($fields as $key => $def) {
                [$label, $type, $help] = $def;
                $name = self::field($key);
                $made = match ($type) {
                    'toggle' => [Toggle::make($name)],
                    'number' => [TextInput::make($name)->numeric()],
                    'money' => [TextInput::make($name)->inputMode('decimal')->regex('/^\d+([.,]\d{1,2})?$/')->suffix('€')],
                    'textarea' => [Textarea::make($name)->rows(4)->autosize()],
                    'secret' => [TextInput::make($name)->password()->revealable()->placeholder(Setting::get($key) ? 'Записан - оставете празно, за да не се сменя' : 'Не е въведен')],
                    'image' => [\Filament\Forms\Components\FileUpload::make($name)->image()->disk('public')->directory(\App\Filament\Support\Fields::datedDir('site'))->imageEditor()],
                    'select' => [Select::make($name)->options($def[4])->native(false)],
                    'languages' => [\Filament\Forms\Components\CheckboxList::make($name)->options(collect(Lang::all())->map(fn ($l) => $l['name']))->columns(2)],
                    'translated' => collect(Lang::all())->map(fn ($l, $code) => TextInput::make($name.'.'.$code)->label($label.' - '.$l['name']))->values()->all(),
                    default => [TextInput::make($name)],
                };
                if ($type !== 'translated') {
                    $made[0]->label($label);
                }
                end($made)->helperText($help ?: null);
                $inputs = [...$inputs, ...$made];
            }
            foreach ($inputs as $input) {
                $input->inlineLabel();
            }
            $tabs[] = Tab::make($group)->schema($inputs);
        }

        return $schema->components([Tabs::make('groups')->tabs($tabs)->persistTabInQueryString('razdel')])->statePath('data');
    }

    public function save(): void
    {
        try {
            $state = $this->form->getState();
            foreach (self::groups() as $fields) {
                foreach ($fields as $key => $def) {
                    $value = data_get($state, self::field($key));
                    if ($def[1] === 'secret' && ($value === null || $value === '')) {
                        continue;
                    }
                    if ($def[1] === 'secret') {
                        $value = encrypt($value);
                    }
                    if ($def[1] === 'image') {
                        $value = \App\Support\Images::optimize(is_array($value) ? (array_values($value)[0] ?? null) : $value, 2000);
                    }
                    if ($def[1] === 'number') {
                        $value = (int) $value;
                    }
                    if ($def[1] === 'money') {
                        // В полето е в евро, пази се в центове.
                        $value = (int) round(((float) str_replace(',', '.', (string) $value)) * 100);
                    }
                    Setting::put($key, $value);
                }
            }
            Notification::make()->title('Настройките са запазени')->success()->send();
        } catch (\Illuminate\Validation\ValidationException $e) {
            Notification::make()->title('Не са запазени - проверете полетата')->danger()->send();
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('Не са запазени: '.$e->getMessage())->danger()->send();
        }
    }
}
