# Pirshestvo.bg - кетъринг сайт

Луксозен сайт за кетъринг "Пиршество". Слоганът е "Кетъринг за събития" - не наблягаме, че е само за София. Основен домейн pirshestvo.bg, pirshestvo.com пренасочва към .bg (правило в Cloudflare).

## Хостинг и качване
- Споделен хостинг JetHost "План Старт" (cPanel, сървър eu108.jethosting.com, потребител urocico, IP 51.195.15.20), PHP 8.5.
- Хранилището е клонирано в `~/pirshestvo.bg`, уеб папката е `~/pirshestvo.bg/public`.
- Cron всяка минута пуска `deploy/pull.sh`: при нови промени в `main` ги прилага и пуска `deploy/after-pull.sh`.
- Еднократни команди на сървъра: нов файл `deploy/run/NNNN-име.sh` - пуска се веднъж автоматично. Изходът е в `~/.pirshestvo-deploy.log` (пази се само последните 400 реда).
- Старите файлове на uroci.net са в `~/old` - не се пипат.
- DNS и SSL през Cloudflare (акаунт Kal@kaldata.com).

## Правила
- Целият текст на български; само първата дума с главна буква; само обикновено тире "-", никога дълги тирета.
- Дати 24.11.2026, часове 24-часови.
- Красив дизайн и добро UX на телефон и компютър; дизайн промени първо се рисуват и се чака одобрение.
- Лого: "ПИРШЕСТВО" с Ш като златна вилица с дръжка (вариант 13б), шрифт Forum.

## Изпробване преди "готово" (правило на Калин, D1)
- Всичко, което се добавя или променя, се изпробва, преди да се каже "готово": всяко действие се натиска наистина, на компютър и на телефон, на българската и английската версия (и на другите езици), и се гледа за грешки и грозни места.
- Обиколката: работният поток `site-walk.yml` (пуска се на ръка: `gh workflow run site-walk.yml`) вдига сайта в GitHub Actions с примерни данни (`WalkSeeder`) и тестов Stripe (stripe-mock) и пуска `tools/shots/crawl.mjs` (всички страници, профилът и панелът като администратор и редактор) и `tools/shots/flows.mjs` (количка, поръчка с капаро до Stripe, промокод, калкулатор, бюлетин, контакти, регистрация, вход, адрес, език, тема, филтри, "Запази" в панела). Отчетът `report.txt`, `flows/flows.txt` и снимките са в клона `site-walk`. Никога срещу живия сайт; проверка на живо само чете.
- Пълната обиколка се пуска само когато Калин я поиска. След всяка промяна се изпробват само новите и променените неща: `gh workflow run site-walk.yml -f pages=/events -f flows=event-calc` (страници и действия през запетая; `admin` = целия панел; празно = всичко).
- Нова страница влиза в `SEEDS` на crawl.mjs, ново действие - стъпка във flows.mjs. Всяко `throttle:N,M` е с име (`throttle:N,M,<име>`), тестът го пази.

## Технологии
- Laravel 13 (без Vite/Node - стиловете са в `public/css/site.css`). Зависимостите се инсталират на хостинга от `deploy/after-pull.sh` (composer в `~/bin`, заключените версии от `composer.lock`), `vendor/` не е в Git.
- `.env` и MySQL базата (`urocico_pirsh`) се създават автоматично при първото качване.
- Дизайн: вариант А "Изумрудено и злато" (тъмнозелено #0E1D18, злато #D8B26A, шрифтове Forum / Cormorant Garamond / Manrope).
- Докато сайтът не е пуснат (`site.indexing` изключено): `noindex` в шаблона и заглавка `X-Robots-Tag: noindex, nofollow`; robots.txt НЕ забранява сайта (само панела), иначе Google не вижда noindex и вече индексираната страница остава (Search Console, 21.12.2026).

## Магазин (от 17.12.2026)
- Админ панел: Filament 5 на `/upravlenie` (config `site.admin_path`, не е /admin). Роли: admin (всичко), editor (без потребители, настройки и зони), customer. Администратор се създава с `php artisan admin:create` в терминала на cPanel.
- Езици: `config/site.php` -> languages (bg, en, de, fr, ru, uk, tr) + `lang/<код>/shop.php`. Преводими полета са JSON, четат се с `$model->tr('name')`. Адреси: `lr('menu')`.
- Суми: цели евроцентове, показват се само с `money()` / `Money::format()`.
- Дизайни: `resources/views/themes/<име>` + `public/themes/<име>/site.css`, изгледите се викат с `theme::`. Избор в Настройки.
- Настройки: `App\Filament\Pages\SettingsPage::groups()` - нов ред там = нова настройка; четат се със `setting('ключ')`, тайните със `Setting::secret()`.
- Плащания: Stripe Checkout (`App\Support\Stripe`), webhook `/stripe/webhook`; капаро при плащане при доставка над сума (Настройки > Плащания).
- Ботове: `Bots::check($request)` във всяка форма за гости + `@include('theme::partials.bot')` (Turnstile, капан, throttle).
- Локално няма vendor (packagist е спрян в средата) - проверката е на хостинга: скрипт в `deploy/run` и логът.
- Правилата на "БГ Сайт" са в `docs/02-bg-site-pravila.md` и важат за всяка промяна; състоянието по тях е в `docs/03-bg-site-sastoyanie.md`. Планът е в `docs/01-plan.md`.
- Изкуствен интелект (както в eMenu): `App\Support\Ai` (текст с Claude, снимки с OpenAI), `ProductAi` (описание, състав, алергени, превод), `Jobs\EnhanceProductPhoto` (оригиналът се пази в `product_images.original_path`). Бутоните са под полетата във формата на продукта. Опашката върви от cron-а в `deploy/pull.sh`.
- Тестове: `tests/Feature/SiteTest.php`, пускат се в GitHub Actions при всеки push (`.github/workflows/tests.yml`); резултатът се гледа с `gh api repos/kaldata2/pirshestvo/actions/runs`. Push в `main` качва на живо веднага - преди тестовете.
- Вход в панела: двуфакторен вход е задължителен; "Запомни това устройство" е в `App\Support\TrustedDevices` и `App\Filament\Pages\Auth\Login`.
- Преводимо поле в колона на таблица: `->state(fn ($record) => $record->tr('name', 'bg'))`, не `formatStateUsing`. В closure на Filament параметрите са с точните имена (`$query`, `$record`, `$state`, `$get`, `$set`).
- Писма: всяко писмо е `@extends('mail.layout')` (таблици, 600 px, тъмнозелена шапка с `public/brand/mail-logo.png`, долна част с контактите от настройките), бутоните са `@include('mail.partials.button', ['url' => …, 'label' => …])`. Без `Mail::raw` и без готовия изглед на Laravel.
- Поща: pirshestvo.bg е домейн-псевдоним в Google Workspace на kaldata.com (MX `smtp.google.com`), затова info@ и sales@pirshestvo.bg влизат в кутиите info@ и sales@kaldata.com. Сайтът праща от noreply@pirshestvo.bg през хостинга (SPF включва и Google).
- Лого със слоган (вариант Б, одобрен на 17.12.2026): „КЕТЪРИНГ“ под „ПИР“ и „ЗА СЪБИТИЯ“ под „ЕСТВО“, от двете страни на дръжката. На сайта логото е в стария си размер (189 px, не се уголемява) и слоганът е пропорционално малък под него (решение на Калин); само в малките места (`['tag' => false]`: страничното меню, долната част, панелът) е без слоган. Слоганът е подравнен по ръбовете на „П“ и „О“. Векторните файлове с букви в криви (SVG, PDF, EPS, PNG) са в `brand/logo/` и се правят с `python3 tools/logo.py`; картинката за писмата е `public/brand/mail-logo.png`.
- SEO на всяка страница (правило на Калин, като в eMenu и Uroci): всяка публична страница има свое заглавие за раздела на браузъра и за Google (`@section('meta_title', …)`, до 60 знака преди името на марката) и описание (`@section('description', …)`) с думите, с които хората търсят на този език - текстовете са в `lang/<код>/seo.php` на всички езици; каноничен адрес, hreflang, og: и twitter: идват от общия шаблон; микроданни schema.org през `App\Support\Seo` (начална: фирмата и сайта; меню: трохи и списък; продукт: Product с цена; услуги: Service; контакти: ContactPage; страници: трохи). Нова страница без тези неща не се пуска; тестът `test_every_page_has_search_title_description_and_schema` го пази.
- Готови менюта (D 18.12.2026): `Package` -> `PackageSlot` -> `PackageSlotOption` (продукт + доплащане на човек). В количката са в сесия `cart_sets`; `Cart::lines()` дава еднакви редове за продукти и менюта (`type`, `name`, `url`, `image`, `unit`, `details`). В поръчката: `order_items.package_id` и `details` (choices + lines); показване с `$item->label()` и `$item->detailLines()`.
- Зони за доставка: `delivery_zones.radius_km` от кухнята (`shop.kitchen_lat/lng`); `App\Support\Geo` (Nominatim от сървъра, кеш 30 дни); при поръчка намереният адрес решава зоната. Карта: `partials/delivery-map` (Leaflet в `public/vendor/leaflet`, плочки OpenStreetMap), проверка: `partials/address-check` + поле с `data-addr-check`.
- Събития за статистика: `pirTrack('ViewContent'|'AddToCart'|'InitiateCheckout'|'Purchase', {...})` - чакат в `pirQ` до "Приемам", после отиват към Meta пиксела и Google Analytics. Нова страница с покупка подава събитие така.
- В Blade не се ползва `@json([...])` с масив (запетаите го чупят) - `{{ json_encode([...]) }}` в атрибут, `{!! json_encode([...], JSON_HEX_TAG) !!}` в скрипт.
- Промени с риск: първо в клон `wip/...` (тестовете се пускат и там), после в `main`.
- Задачи по график: `routes/console.php` (`Schedule::`), пускат се от `deploy/pull.sh` (`schedule:run` всяка минута). Сега: `reviews:ask` (писмо за отзив ден след доставката, 10-20 ч., подписан адрес `review.order` за 60 дни, отзивът получава `order_id` и знак „Потвърдена поръчка“) и `newsletter:prune`.
- Правните страници: черновите са в `database/seeders/data/pages.php` (bg) и `pages.<език>.php`; `PageTranslationsSeeder` попълва само нередактиран текст.
- Сигурност на входа: `App\Support\LoginGuard` (5 грешни опита за имейл - заключване 15 мин., после по-дълго), освен `throttle` по IP; паролите - `Password::defaults()` (поне 8 знака, без изтекли пароли), bcrypt 12; смяна на парола иска сегашната и сменя `remember_token`; сесиите са шифровани и само по HTTPS. Картите никога не минават през сървъра - Stripe Checkout, webhook-ът проверява подписа.
- Страницата на поръчката (`/order/{номер}`) се отваря само с ключа от връзката (`$order->url()`, `Order::accessKey()`) или от собственика - никога само по номер. Нова връзка към поръчка се прави с `$order->url()`.
- Администратор и редактор не влизат през `/login` на сайта (там няма двуфакторен код) - `AuthController::login` ги праща към входа на панела.
- Отказана поръчка връща ваучера и кода за отстъпка (`Order::releaseHolds()`, веднъж - `holds_released_at`); неплатена поръчка с карта се отказва сама след 3 часа (`orders:expire-unpaid`, страницата на Stripe е отворена 2 часа). Писмата за поръчка: `$order->sendPlacedMails()` (и от webhook-а).
- robots.txt след пускането забранява само адреси без страница за Google (лични връзки, служебни заявки); страниците с `noindex` (количка, вход, филтри) не се забраняват там, иначе Google не вижда noindex. sitemap.xml е с `lastmod`; втора страница на списък е със свой каноничен адрес (`?page=N`).
- Неплатена поръчка (с карта или с капаро) има бутон "Платете сега" на страницата си (`Order::payable()`, `order.pay`); трите часа до отказа се броят от последния опит. Ново място, което предлага плащане на поръчка, пита `payable()`.
- Версиите на библиотеките са заключени в `composer.lock` (D5): сървърът, тестовете и обиколката пускат само `composer install`. Обновяване - само на ръка с `gh workflow run update-libs.yml` (тегли новите версии, пуска тестовете и чак тогава записва `composer.lock` в `main`). Нова библиотека в `composer.json` -> пусни същия поток, иначе `composer install` отказва.
- Филтри и подредба в списък (D6): формуляри GET с бутони, никога връзки (`$hidden()` в `menu.blade.php`) - Google обхождаше хиляди комбинации (Search Console, 27.12.2026). Връзките към категории са чисти, с `data-keep-filters` (скриптът добавя избраното при натискане). Нов филтър се прави така; тестът пази да няма `href` с `diet` или `sort=`.

