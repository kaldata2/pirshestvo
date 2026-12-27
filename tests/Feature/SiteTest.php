<?php

namespace Tests\Feature;

use App\Models\EventInquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_public_pages_open_in_every_language(): void
    {
        foreach (['', '/en', '/de', '/fr', '/ru', '/uk', '/tr'] as $p) {
            foreach (['/', '/menu', '/menu/plata', '/p/kanapeta-asorti', '/events', '/office', '/contacts', '/cart', '/login', '/register', '/forgot-password', '/page/terms'] as $u) {
                $res = $this->get(rtrim($p.$u, '/') ?: '/');
                $res->assertOk();
                $this->assertSame(1, substr_count($res->getContent(), '<h1'), "едно H1 на $p$u");
            }
        }
        $this->get('/menu?diet[]=vegan&sort=price_asc')->assertOk();
        // Филтрите са бутони, не връзки (Google не обхожда комбинациите им); странни стойности в адреса не дават грешка.
        foreach (['/menu', '/menu?diet[]=vegan&sort=price_asc', '/en/menu?diet[]=vegan'] as $u) {
            $this->assertDoesNotMatchRegularExpression('/href="[^"]*(diet|sort=)/', $this->get($u)->getContent(), "връзка с филтър на $u");
        }
        $this->get('/menu?diet[]=vegan&sort=price_asc')->assertSee('name="diet[]" value="vegan"', false);
        foreach (['/menu?diet[0][a]=1', '/menu?diet=abc&sort[]=1', '/menu?sort[a][b]=1&page=abc', '/menu?page[]=2'] as $u) {
            $this->get($u)->assertOk();
        }
        $this->get('/nyama-takava')->assertNotFound();
    }

    public function test_seo_files(): void
    {
        // Преди пускането robots.txt пуска Google навсякъде (освен панела), за да види noindex и да махне страниците.
        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringNotContainsString("Disallow: /\n", $robots);
        $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('noindex, nofollow', false);
        Setting::put('site.indexing', true);
        $this->get('/')->assertHeaderMissing('X-Robots-Tag');
        // След пускането: страниците с noindex (количка, вход, филтри) не се забраняват в robots.txt, за да види Google noindex.
        $live = $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:')->assertSee('Disallow: /order/')->getContent();
        foreach (['/cart', '/login', '/checkout', 'sort='] as $open) {
            $this->assertStringNotContainsString('Disallow: '.$open, $live);
            $this->assertStringNotContainsString($open."\n", $live);
        }
        $this->get('/login')->assertSee('noindex, follow', false);
        $this->get('/cart')->assertSee('noindex, follow', false);
        $map = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<lastmod>'.now()->toDateString().'</lastmod>', $map);
        $this->get('/reviews?page=2')->assertSee('<link rel="canonical" href="'.url('/reviews').'?page=2">', false);
        $this->get('/menu?sort=price_asc')->assertSee('noindex, follow', false);
        $this->get('/menu')->assertDontSee('noindex', false);
        $this->get('/cart')->assertSee('noindex, follow', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/p/kanapeta-asorti');
        $this->get('/llms.txt')->assertOk();
        $this->get('/p/kanapeta-asorti')->assertSee('application/ld+json', false)->assertSee('rel="canonical"', false);
    }

    public function test_cart_and_cash_order(): void
    {
        $p = Product::where('slug', 'goliamo-plato')->first();
        $this->post('/cart/add', ['product' => $p->id, 'qty' => 2])->assertRedirect();
        $this->get('/cart')->assertOk()->assertSee($p->tr('name'));
        $this->post('/cart/coupon', ['code' => 'pirshestvo10'])->assertSessionHasNoErrors();
        $this->get('/checkout')->assertOk();
        $res = $this->post('/checkout', $this->orderData());
        $res->assertSessionHasNoErrors();
        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame(23800, $order->subtotal_cents);
        $this->assertSame(2380, $order->discount_cents);
        $this->assertSame(0, $order->delivery_cents); // над прага за безплатна доставка
        $this->assertSame(21420, $order->total_cents);
        // Страницата на поръчката е с лични данни: само с ключа от връзката, не само по номер.
        $res->assertRedirect($order->url());
        $this->get($order->url())->assertOk()->assertSee($order->number);
        $this->get('/order/'.$order->number)->assertNotFound();
        $this->get('/order/'.$order->number.'?k=greshen')->assertNotFound();
    }

    public function test_deposit_is_required_over_threshold(): void
    {
        Setting::put('pay.deposit_from_cents', 10000);
        Setting::put('pay.deposit_percent', 30);
        $p = Product::where('slug', 'goliamo-plato')->first();
        $this->post('/cart/add', ['product' => $p->id, 'qty' => 1]);
        $this->post('/checkout', $this->orderData())->assertSessionHasNoErrors();
        $order = Order::first();
        $this->assertSame((int) round($order->total_cents * 0.3), $order->deposit_cents);
        $this->get($order->url())->assertOk();
    }

    public function test_event_inquiry_and_contact(): void
    {
        $this->post('/events', ['event_type' => 'wedding', 'service_style' => 'buffet', 'guests' => 50, 'extras' => ['drinks', 'staff'],
            'name' => 'Иван', 'phone' => '0888', 'email' => 'ivan@example.com'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(50 * 3200 + 50 * 800 + 2 * 9000, EventInquiry::first()->estimate_cents);
        $this->post('/contacts', ['name' => 'Иван', 'email' => 'ivan@example.com', 'message' => 'Здравейте', 'consent' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('contact_messages', 1);
        $this->post('/newsletter', ['email' => 'ivan@example.com'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'ivan@example.com', 'confirmed_at' => null]);
    }

    public function test_bots_are_stopped_by_the_hidden_field(): void
    {
        $this->post('/contacts', ['name' => 'Bot', 'email' => 'b@example.com', 'message' => 'spam', 'consent' => 1, 'website' => 'http://spam'])->assertStatus(422);
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_register_account_address_and_reorder(): void
    {
        $this->post('/register', ['name' => 'Мария', 'email' => 'maria@example.com', 'phone' => '0899', 'password' => 'parola-12345', 'password_confirmation' => 'parola-12345', 'terms' => 1])
            ->assertSessionHasNoErrors()->assertRedirect('/account');
        $user = User::where('email', 'maria@example.com')->first();
        $this->assertSame('customer', $user->role);
        $this->actingAs($user)->get('/account')->assertOk();
        $p = Product::where('slug', 'goliamo-plato')->first();
        $this->post('/cart/add', ['product' => $p->id, 'qty' => 1]);
        $this->post('/checkout', $this->orderData())->assertSessionHasNoErrors();
        $this->assertSame(1, $user->addresses()->count());
        $order = $user->orders()->first();
        $this->assertNotNull($order);
        $this->post('/account/reorder/'.$order->number)->assertRedirect('/cart');
        $this->get('/account')->assertOk()->assertSee($order->number);
        $this->post('/account/delete', ['password' => 'parola-12345'])->assertRedirect('/');
        $this->assertDatabaseMissing('users', ['email' => 'maria@example.com']);
        $this->assertDatabaseHas('orders', ['number' => $order->number, 'user_id' => null]);
    }

    public function test_guest_cannot_open_account_and_role_cannot_be_forged(): void
    {
        $this->get('/account')->assertRedirect('/login');
        $this->get('/de/account')->assertRedirect('/de/login');
        $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'phone' => '1', 'password' => 'parola-12345', 'password_confirmation' => 'parola-12345', 'terms' => 1, 'role' => 'admin']);
        $this->assertSame('customer', User::where('email', 'x@example.com')->value('role'));
    }

    public function test_admin_panel_roles(): void
    {
        $path = '/'.config('site.admin_path');
        $this->get($path)->assertRedirect();
        $mk = function (string $role) {
            $u = User::create(['name' => $role, 'email' => $role.'@example.com', 'password' => 'parola-12345']);
            $u->forceFill(['role' => $role, 'app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();

            return $u;
        };
        $this->actingAs($mk('customer'))->get($path)->assertForbidden();
        $editor = $mk('editor');
        foreach (['', '/products', '/products/create', '/categories', '/orders', '/event-inquiries', '/coupons', '/newsletter-subscribers', '/pages', '/messages', '/errors', '/reviews', '/gallery', '/gallery/create', '/campaigns', '/campaigns/create', '/vouchers', '/vouchers/create', '/packages', '/packages/create'] as $u) {
            $this->actingAs($editor)->get($path.$u)->assertOk();
        }
        foreach (['/settings', '/users', '/delivery-zones'] as $u) {
            $this->actingAs($editor)->get($path.$u)->assertForbidden();
        }
        $admin = $mk('admin');
        $this->flushSession(); // друг потребител в същия тест
        $this->seed(\Database\Seeders\PackageDemoSeeder::class);
        foreach (['/settings', '/users', '/users/create', '/delivery-zones', '/delivery-zones/'.\App\Models\DeliveryZone::first()->id.'/edit', '/products/'.Product::first()->id.'/edit', '/packages/'.\App\Models\Package::first()->id.'/edit', '/orders/'.Order::create(['number' => 'T-1', 'name' => 'x', 'email' => 'x@x.bg', 'phone' => '1', 'delivery_date' => now(), 'delivery_slot' => '10:00', 'subtotal_cents' => 1, 'total_cents' => 1])->id.'/edit'] as $u) {
            $this->actingAs($admin)->get($path.$u)->assertOk();
        }
    }

    public function test_trusted_device_skips_the_code_until_password_changes(): void
    {
        $u = User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'parola-12345']);
        $this->assertFalse(\App\Support\TrustedDevices::trusts($u));
        \App\Support\TrustedDevices::remember($u, '30');
        $cookie = collect(\Illuminate\Support\Facades\Cookie::getQueuedCookies())->first(fn ($c) => $c->getName() === \App\Support\TrustedDevices::COOKIE);
        $this->assertNotNull($cookie);
        request()->cookies->set(\App\Support\TrustedDevices::COOKIE, $cookie->getValue());
        $this->assertTrue(\App\Support\TrustedDevices::trusts($u));
        $other = User::create(['name' => 'B', 'email' => 'b@example.com', 'password' => 'parola-12345']);
        $this->assertFalse(\App\Support\TrustedDevices::trusts($other));
        $u->update(['password' => 'druga-parola-1']);
        $this->assertFalse(\App\Support\TrustedDevices::trusts($u->fresh()));
        $this->get('/'.config('site.admin_path').'/login')->assertOk();
    }

    public function test_ai_fills_and_translates_a_product(): void
    {
        Setting::put('ai.anthropic_key', encrypt('sk-ant-test'));
        \Illuminate\Support\Facades\Http::fake(['api.anthropic.com/*' => \Illuminate\Support\Facades\Http::sequence()
            ->push(['content' => [['type' => 'text', 'text' => '```json'."\n".'{"short":"Сьомга и копър","description":"Хапки със сьомга.","ingredients":"сьомга, хляб","allergens":["fish","gluten","nonsense"],"diets":[]}'."\n".'```']]])
            ->push(['content' => [['type' => 'text', 'text' => '{"name":{"en":"Salmon bites","de":"Lachshäppchen","fr":"Bouchées au saumon","ru":"Закуски с лососем","uk":"Закуски з лососем","tr":"Somonlu lokmalar"}}']]])
            ->push(['content' => [['type' => 'text', 'text' => '{"en":{"name":"Salmon bites","short":"Salmon"},"de":{"name":"Lachs","short":"Lachs"}}']]])]);
        $r = \App\Support\ProductAi::describe('Хапки със сьомга');
        $this->assertSame(['gluten', 'fish'], $r['allergens']);
        $this->assertSame('Сьомга и копър', $r['short']);
        $t = \App\Support\ProductAi::translate(['name' => 'Хапки със сьомга', 'short' => '']);
        $this->assertSame('Lachshäppchen', $t['name']['de']);
        $this->assertCount(6, $t['name']);
        // Моделът понякога връща език -> поле; и това се приема.
        $t = \App\Support\ProductAi::translate(['name' => 'Хапки', 'short' => 'Сьомга']);
        $this->assertSame('Lachs', $t['short']['de']);
    }

    public function test_text_settings_are_read_back(): void
    {
        Setting::put('contact.phone', '0885 306 090');
        Setting::put('shop.min_order_cents', 7000);
        $this->assertSame('0885 306 090', setting('contact.phone'));
        $this->assertSame(7000, setting('shop.min_order_cents'));
        $this->get('/')->assertSee('0885 306 090');
    }

    public function test_errors_are_logged(): void
    {
        foreach ([1, 2] as $i) {
            \App\Models\ErrorLog::record(new \RuntimeException('проба'));
        }
        $this->assertSame(2, \App\Models\ErrorLog::first()->count);
        $this->assertDatabaseCount('error_logs', 1);
    }

    private function orderData(): array
    {
        return [
            'delivery_method' => 'delivery', 'zone' => \App\Models\DeliveryZone::orderBy('sort_order')->first()->id, 'address' => 'ул. Проба 1',
            'date' => \App\Http\Controllers\CheckoutController::dates()[0]->format('Y-m-d'), 'slot' => \App\Http\Controllers\CheckoutController::slots()[0],
            'name' => 'Иван Иванов', 'phone' => '0888123456', 'email' => 'ivan@example.com', 'payment' => 'cash', 'terms' => 1,
        ];
    }

    public function test_mails_use_the_brand_layout(): void
    {
        Setting::put('contact.email', 'info@pirshestvo.bg');
        $sub = \App\Models\NewsletterSubscriber::create(['email' => 'a@example.com', 'locale' => 'de', 'token' => 'tok123']);
        $html = (new \App\Mail\NewsletterConfirm($sub))->locale('de')->render();
        $this->assertStringContainsString('brand/mail-logo.png', $html);
        $this->assertStringContainsString('info@pirshestvo.bg', $html);
        $this->assertStringContainsString('role="presentation"', $html);
        $user = User::create(['name' => 'A', 'email' => 'm@example.com', 'password' => 'parola-12345']);
        $mail = (new \App\Notifications\ResetPasswordLink('abc'))->toMail($user);
        $this->assertStringContainsString('brand/mail-logo.png', (string) $mail->render());
    }

    public function test_money_settings_are_entered_in_euro(): void
    {
        $u = User::create(['name' => 'A', 'email' => 'adm@example.com', 'password' => 'parola-12345']);
        $u->forceFill(['role' => 'admin', 'app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();
        $this->actingAs($u);
        \Filament\Facades\Filament::setCurrentPanel('admin');
        \Livewire\Livewire::test(\App\Filament\Pages\SettingsPage::class)
            ->assertSet('data.pay__deposit_from_cents', '0')
            ->set('data.pay__deposit_from_cents', '300')
            ->set('data.shop__min_order_cents', '49,90')
            ->call('save');
        $this->assertSame(30000, (int) setting('pay.deposit_from_cents'));
        $this->assertSame(4990, (int) setting('shop.min_order_cents'));
    }

    public function test_every_page_has_search_title_description_and_schema(): void
    {
        $this->seed(\Database\Seeders\PackageDemoSeeder::class);
        $product = Product::first();
        foreach (['bg' => '', 'de' => '/de'] as $lang => $prefix) {
            $titles = [];
            foreach (['', '/menu', '/menu/'.$product->category->slug, '/p/'.$product->slug, '/events', '/office', '/contacts', '/reviews', '/gallery', '/gift-voucher', '/menus', '/menus/demo-menyu-klasik', '/delivery'] as $path) {
                $html = $this->get(($prefix.$path) ?: '/')->assertOk()->getContent();
                preg_match('~<title>(.*?)</title>~s', $html, $m);
                $this->assertNotEmpty($m[1] ?? '', $lang.$path);
                $this->assertLessThanOrEqual(75, mb_strlen(html_entity_decode($m[1])), $lang.$path.': '.$m[1]);
                $titles[] = $m[1];
                preg_match('~<meta name="description" content="(.*?)">~s', $html, $d);
                $this->assertGreaterThan(50, mb_strlen(html_entity_decode($d[1] ?? '')), $lang.$path);
                $this->assertStringContainsString('application/ld+json', $html, $lang.$path);
                $this->assertStringContainsString('twitter:title', $html);
                foreach (explode('<script type="application/ld+json">', $html) as $n => $chunk) {
                    if ($n > 0) {
                        $this->assertIsArray(json_decode(explode('</script>', $chunk)[0], true), $lang.$path);
                    }
                }
            }
            $this->assertSame(count($titles), count(array_unique($titles)), 'повтарящи се заглавия: '.$lang);
        }
        $this->assertStringContainsString('"@type":"Service"', $this->get('/events')->getContent());
        $this->assertStringContainsString('"@type":"ItemList"', $this->get('/menu')->getContent());
        $this->assertStringContainsString('"@type":"Product"', $this->get('/p/'.$product->slug)->getContent());
    }

    public function test_reviews_are_shown_only_after_approval(): void
    {
        $this->post('/reviews', ['name' => 'Мария', 'rating' => 5, 'text' => 'Всичко беше вкусно и навреме.', 'consent' => 1])->assertRedirect();
        $this->assertDatabaseHas('reviews', ['name' => 'Мария', 'is_approved' => false]);
        $this->get('/reviews')->assertDontSee('Всичко беше вкусно');
        $this->post('/reviews', ['name' => 'X', 'rating' => 9, 'text' => 'кратко'])->assertSessionHasErrors(['rating', 'text', 'consent']);
        \App\Models\Review::first()->update(['is_approved' => true]);
        $this->get('/reviews')->assertSee('Всичко беше вкусно')->assertSee('AggregateRating', false);
        $this->get('/')->assertSee('Всичко беше вкусно');
    }

    public function test_gallery_album_is_public(): void
    {
        $album = \App\Models\GalleryAlbum::create(['title' => ['bg' => 'Сватба в Банско'], 'slug' => 'svatba-bansko', 'is_active' => true]);
        $album->photos()->create(['path' => 'demo/hero.jpg', 'alt' => ['bg' => 'Маса']]);
        $this->get('/gallery')->assertOk()->assertSee('Сватба в Банско');
        $this->get('/gallery/svatba-bansko')->assertOk()->assertSee('ImageGallery', false)->assertSee('Маса');
        $this->get('/en/gallery/svatba-bansko')->assertOk();
        $album->update(['is_active' => false]);
        $this->get('/gallery/svatba-bansko')->assertNotFound();
    }

    public function test_gift_voucher_pays_part_of_an_order(): void
    {
        $v = \App\Models\GiftVoucher::create(['amount_cents' => 3000, 'buyer_name' => 'Иван', 'buyer_email' => 'i@example.com', 'status' => 'active', 'expires_at' => now()->addYear()]);
        $this->assertStringStartsWith('PIR-', $v->code);
        $product = Product::first();
        $this->post('/cart/add', ['product' => $product->id, 'qty' => $product->min_qty]);
        $this->post('/cart/coupon', ['code' => strtolower($v->code)])->assertSessionHas('voucher', $v->code);
        $this->get('/cart')->assertSee($v->code);
        $zone = \App\Models\DeliveryZone::first();
        $date = collect(\App\Http\Controllers\CheckoutController::dates())->first()->format('Y-m-d');
        $this->post('/checkout', [
            'delivery_method' => 'delivery', 'zone' => $zone->id, 'address' => 'ул. Тест 1', 'date' => $date,
            'slot' => \App\Http\Controllers\CheckoutController::slots()[0], 'name' => 'Иван', 'phone' => '0888', 'email' => 'i@example.com',
            'payment' => 'cash', 'terms' => 1,
        ])->assertRedirect();
        $order = Order::latest('id')->first();
        $this->assertSame($v->code, $order->voucher_code);
        $this->assertSame(min(3000, $order->subtotal_cents - $order->discount_cents + $order->delivery_cents), $order->voucher_cents);
        $this->assertSame(3000 - $order->voucher_cents, $v->fresh()->balance_cents);
        $this->assertNull(\App\Models\GiftVoucher::findUsable('NOPE'));
    }

    public function test_campaign_goes_to_confirmed_subscribers_in_their_language(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        \App\Models\NewsletterSubscriber::create(['email' => 'a@example.com', 'locale' => 'de', 'confirmed_at' => now()]);
        \App\Models\NewsletterSubscriber::create(['email' => 'b@example.com', 'locale' => 'bg']);
        \App\Models\NewsletterSubscriber::create(['email' => 'c@example.com', 'locale' => 'bg', 'confirmed_at' => now(), 'unsubscribed_at' => now()]);
        $c = \App\Models\NewsletterCampaign::create(['subject' => ['bg' => 'Ново меню', 'de' => 'Neues Menü'], 'body' => ['bg' => "Текст\n\n[Меню](https://pirshestvo.bg/menu)"], 'status' => 'sending']);
        (new \App\Jobs\SendCampaign($c->id))->handle();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\CampaignMail::class, 1);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\CampaignMail::class, fn ($m) => $m->hasTo('a@example.com'));
        $this->assertSame('sent', $c->fresh()->status);
        $html = (new \App\Mail\CampaignMail($c, \App\Models\NewsletterSubscriber::first()))->locale('de')->render();
        $this->assertStringContainsString('newsletter/unsubscribe', $html);
    }

    public function test_guest_pages_are_cached_with_a_fresh_csrf_token(): void
    {
        $first = $this->get('/contacts');
        $first->assertHeader('X-Page-Cache', 'MISS');
        $this->flushSession();
        $second = $this->get('/contacts');
        $second->assertHeader('X-Page-Cache', 'HIT');
        $this->assertStringNotContainsString(\App\Support\PageCache::TOKEN, $second->getContent());
        $this->assertStringContainsString(csrf_token(), $second->getContent());
        Setting::put('contact.hours', 'пон-пет 09:00-18:00');
        $this->get('/contacts')->assertHeader('X-Page-Cache', 'MISS')->assertSee('пон-пет 09:00-18:00');
        $this->get('/cart')->assertHeaderMissing('X-Page-Cache');
    }

    public function test_set_menu_with_swaps_goes_to_cart_order_and_reorder(): void
    {
        $this->seed(\Database\Seeders\PackageDemoSeeder::class);
        \Illuminate\Support\Facades\Http::fake(['nominatim.openstreetmap.org/*' => \Illuminate\Support\Facades\Http::response([['lat' => '42.6950', 'lon' => '23.3250', 'display_name' => 'София']])]);
        $pk = \App\Models\Package::withAll()->where('slug', 'demo-menyu-klasik')->first();
        $this->get('/menus')->assertOk()->assertSee($pk->tr('name'));
        $this->get('/menus/'.$pk->slug)->assertOk()->assertSee('pkg-opt', false);
        $this->get('/en/menus/'.$pk->slug)->assertOk()->assertSee('Classic menu');
        $this->get('/menu')->assertSee($pk->tr('name'));
        $this->get('/')->assertSee($pk->tr('name'));

        // Замяна с доплащане 1,50 € на човек; брой хора под минимума се вдига до него.
        $bites = $pk->slots[0];
        $chef = $bites->options->firstWhere('extra_cents', 150);
        $this->post('/cart/set', ['package' => $pk->id, 'persons' => 3, 'choices' => [$bites->id => $chef->product_id]])->assertRedirect('/cart');
        $line = \App\Support\Cart::lines()->first();
        $this->assertSame(10, $line->qty);
        $this->assertSame((2190 + 150) * 10, $line->total);
        $this->get('/cart')->assertOk()->assertSee($chef->product->tr('name'));
        // Чужд продукт в избора се пренебрегва - остава предложеното.
        $this->post('/cart/set', ['package' => $pk->id, 'persons' => 20, 'choices' => [$pk->slots[1]->id => Product::where('slug', 'mini-burgeri')->value('id')]]);
        $this->assertSame(2, collect(\App\Support\Cart::sets())->count());
        $key = collect(\App\Support\Cart::sets())->keys()->last();
        $this->post('/cart/update', ['set' => $key, 'qty' => 0]);
        $this->assertSame(1, \App\Support\Cart::count());

        $user = User::factory()->create(['role' => 'customer']);
        $this->actingAs($user)->post('/checkout', $this->orderData())->assertSessionHasNoErrors();
        $order = $user->orders()->with('items')->first();
        $item = $order->items->first();
        $this->assertSame($pk->id, $item->package_id);
        $this->assertSame(10, $item->qty);
        $this->assertSame(23400, $item->total_cents);
        $this->assertSame($chef->product_id, $item->details['choices'][$bites->id]);
        $this->get('/account/orders/'.$order->number)->assertOk()->assertSee($chef->product->tr('name'))->assertSee('ostep', false);
        $this->post('/account/reorder/'.$order->number)->assertRedirect('/cart')->assertSessionHas('status');
        $this->assertSame((2190 + 150) * 10, \App\Support\Cart::lines()->first()->total);
        // Чужда поръчка не се отваря.
        $this->actingAs(User::factory()->create(['role' => 'customer']))->get('/account/orders/'.$order->number)->assertNotFound();
    }

    public function test_delivery_address_is_checked_on_the_map(): void
    {
        $this->seed(\Database\Seeders\PackageDemoSeeder::class);
        $this->get('/delivery')->assertOk()->assertSee('data-dz-map', false);
        \Illuminate\Support\Facades\Http::fake(['nominatim.openstreetmap.org/*' => \Illuminate\Support\Facades\Http::sequence()
            ->push([['lat' => '42.6977', 'lon' => '23.4000', 'display_name' => 'Младост']])   // ~6,4 км - втората зона
            ->push([])                                                                        // не е намерен (с града)
            ->push([])                                                                        // не е намерен (без града)
            ->push([['lat' => '42.1354', 'lon' => '24.7453', 'display_name' => 'Пловдив']])]);
        $res = $this->postJson('/delivery/check', ['address' => 'ж.к. Младост 1, бл. 5'])->assertOk()->json();
        $this->assertTrue($res['ok']);
        $this->assertSame(\App\Models\DeliveryZone::where('sort_order', 2)->value('id'), $res['zone']);
        $this->assertSame('not_found', $this->postJson('/delivery/check', ['address' => 'нещо непознато'])->json('state'));
        $out = $this->postJson('/delivery/check', ['address' => 'Пловдив, ул. Главна 1'])->json();
        $this->assertSame('outside', $out['state']);

        // Поръчка: адресът решава зоната (избраната първа зона се сменя с втората), извън зоните - грешка.
        $this->post('/cart/add', ['product' => Product::where('slug', 'goliamo-plato')->value('id'), 'qty' => 1]);
        $this->post('/checkout', ['address' => 'ж.к. Младост 1, бл. 5', 'address_details' => 'вх. Б, ет. 3'] + $this->orderData())->assertSessionHasNoErrors();
        $order = Order::first();
        $this->assertSame(\App\Models\DeliveryZone::where('sort_order', 2)->value('id'), $order->delivery_zone_id);
        $this->assertSame('вх. Б, ет. 3', $order->address_details);
        $this->post('/cart/add', ['product' => Product::where('slug', 'goliamo-plato')->value('id'), 'qty' => 1]);
        $this->post('/checkout', ['address' => 'Пловдив, ул. Главна 1'] + $this->orderData())->assertSessionHasErrors('address');
    }

    public function test_account_shows_favorites_and_edits_an_address(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'name' => 'Мария Петрова']);
        $p = Product::where('slug', 'goliamo-plato')->first();
        $this->actingAs($user)->post('/cart/add', ['product' => $p->id, 'qty' => 1]);
        $this->post('/checkout', $this->orderData())->assertSessionHasNoErrors();
        $this->get('/account')->assertOk()->assertSee('Мария')->assertSee('acc-tiles', false)->assertSee($p->tr('name'));
        $a = $user->addresses()->first();
        $zone = \App\Models\DeliveryZone::where('sort_order', 3)->value('id');
        $this->post('/account/addresses/'.$a->id, ['address' => 'ул. Нова 5', 'details' => 'ет. 2', 'delivery_zone_id' => $zone])->assertRedirect();
        $this->assertDatabaseHas('addresses', ['id' => $a->id, 'address' => 'ул. Нова 5', 'details' => 'ет. 2', 'delivery_zone_id' => $zone]);
        // Чужд адрес не се променя.
        $this->actingAs(User::factory()->create(['role' => 'customer']))->post('/account/addresses/'.$a->id, ['address' => 'x', 'delivery_zone_id' => $zone])->assertNotFound();
    }

    public function test_meta_pixel_and_analytics_wait_for_consent(): void
    {
        $this->get('/')->assertDontSee('id="consent"', false);
        Setting::put('analytics.meta_pixel', '123456789012345');
        $html = $this->get('/p/kanapeta-asorti')->getContent();
        $this->assertStringContainsString('id="consent"', $html);
        $this->assertStringContainsString('123456789012345', $html);
        $this->assertStringContainsString("pirTrack('ViewContent'", $html);
        // Скриптът на Meta се добавя само от функцията след "Приемам", не направо в страницата.
        $this->assertStringNotContainsString('<script src="https://connect.facebook.net', $html);
    }

    public function test_header_menu_and_newsletter_with_turnstile(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('nav-dd', $html);
        $this->assertStringContainsString('/menus', $html);
        $this->assertStringContainsString('/delivery', $html);
        // С ключове за Turnstile формите за гости искат проверката, бюлетинът - само капана.
        Setting::put('bot.turnstile_site', 'site-key');
        Setting::put('bot.turnstile_secret', encrypt('secret'));
        \Illuminate\Support\Facades\Http::fake(['challenges.cloudflare.com/*' => \Illuminate\Support\Facades\Http::response(['success' => false])]);
        $this->post('/newsletter', ['email' => 'ana@example.com'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'ana@example.com']);
        $this->post('/reviews', ['name' => 'Ана', 'rating' => 5, 'text' => 'Много вкусно и навреме, благодарим!', 'consent' => 1])->assertSessionHasErrors('bot');
        $this->post('/newsletter', ['email' => 'bot@example.com', 'website' => 'http://spam'])->assertStatus(422);
    }

    public function test_newsletter_keeps_only_confirmed_emails(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $this->post('/newsletter', ['email' => 'Nova@Example.com'])->assertSessionHasNoErrors();
        $this->post('/newsletter', ['email' => 'nova@example.com']);
        \Illuminate\Support\Facades\Mail::assertSentCount(1); // второ писмо не се праща веднага
        $sub = \App\Models\NewsletterSubscriber::where('email', 'nova@example.com')->first();
        $this->assertNull($sub->confirmed_at);
        // Непотвърден след 7 дни - изтрит; потвърденият остава.
        $sub->forceFill(['created_at' => now()->subDays(8)])->save();
        \App\Models\NewsletterSubscriber::create(['email' => 'ok@example.com', 'token' => 'x1', 'locale' => 'bg', 'confirmed_at' => now()->subDays(20), 'created_at' => now()->subDays(20)]);
        $this->artisan('newsletter:prune')->assertSuccessful();
        $this->assertDatabaseMissing('newsletter_subscribers', ['email' => 'nova@example.com']);
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'ok@example.com']);
    }

    public function test_review_request_mail_after_delivery_and_signed_review(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $this->travelTo(now()->timezone(config('app.timezone'))->setTime(12, 0));
        $order = Order::create(['number' => 'R-1', 'name' => 'Мария Иванова', 'email' => 'm@example.com', 'phone' => '1', 'locale' => 'en', 'status' => 'done',
            'delivery_date' => now()->subDay()->toDateString(), 'delivery_slot' => '10:00', 'subtotal_cents' => 5000, 'total_cents' => 5000]);
        Order::create(['number' => 'R-2', 'name' => 'x', 'email' => 'x@example.com', 'phone' => '1', 'status' => 'cancelled',
            'delivery_date' => now()->subDay()->toDateString(), 'delivery_slot' => '10:00', 'subtotal_cents' => 1, 'total_cents' => 1]);
        $this->artisan('reviews:ask')->assertSuccessful();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ReviewRequestMail::class, 1);
        $this->assertNotNull($order->fresh()->review_asked_at);
        $this->artisan('reviews:ask');
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ReviewRequestMail::class, 1); // веднъж на поръчка

        $html = (new \App\Mail\ReviewRequestMail($order))->render();
        $this->assertStringContainsString('&#9733;', $html);
        $link = \App\Mail\ReviewRequestMail::link($order, 4);
        $this->assertStringContainsString('/en/review/R-1', $link);
        $this->get('/review/R-1')->assertForbidden(); // без подпис
        $this->get($link)->assertOk()->assertSee('Мария');
        $this->post($link, ['name' => 'Мария', 'rating' => 4, 'text' => 'Very tasty and on time, thank you!', 'consent' => 1])->assertRedirect();
        $this->assertDatabaseHas('reviews', ['order_id' => $order->id, 'rating' => 4, 'is_approved' => false]);
        $this->post($link, ['name' => 'Мария', 'rating' => 1, 'text' => 'Втори път не може да се пише.', 'consent' => 1]);
        $this->assertSame(1, \App\Models\Review::count());
        \App\Models\Review::first()->update(['is_approved' => true]);
        $this->get('/reviews')->assertSee('Потвърдена поръчка');
    }

    public function test_legal_pages_exist_in_every_language(): void
    {
        foreach (['en' => 'Terms and conditions', 'de' => 'Allgemeine Geschäftsbedingungen', 'fr' => 'Conditions générales', 'ru' => 'Общие условия', 'uk' => 'Загальні умови', 'tr' => 'Genel koşullar'] as $l => $title) {
            $this->get("/$l/page/terms")->assertOk()->assertSee($title)->assertDontSee('coming soon');
        }
        $this->get('/page/cookies')->assertOk()->assertSee('Google Analytics');
        $this->get('/en/page/privacy')->assertOk()->assertSee('Google and Meta');
    }

    public function test_share_cards_robots_and_llms(): void
    {
        $this->seed(\Database\Seeders\PackageDemoSeeder::class);
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('og:image:width" content="1200"', $html);
        $this->assertStringContainsString('twitter:card" content="summary_large_image"', $html);
        $this->assertStringContainsString('apple-touch-icon', $html);
        // Снимка на продукт става JPEG 1200x630 за споделяне.
        \Illuminate\Support\Facades\Storage::fake('public');
        $img = imagecreatetruecolor(800, 800);
        ob_start(); imagewebp($img); $webp = ob_get_clean();
        \Illuminate\Support\Facades\Storage::disk('public')->put('products/2026/12/18/x.webp', $webp);
        $url = \App\Support\ShareImage::url('products/2026/12/18/x.webp');
        $this->assertStringEndsWith('og/products/2026/12/18/x.jpg', $url);
        [$w, $h] = getimagesize(\Illuminate\Support\Facades\Storage::disk('public')->path('og/products/2026/12/18/x.jpg'));
        $this->assertSame([1200, 630], [$w, $h]);
        $this->assertStringEndsWith('/og.png', \App\Support\ShareImage::url(null));

        $llms = $this->get('/llms.txt')->assertOk()->getContent();
        $this->assertStringContainsString('/menus/demo-menyu-klasik', $llms);
        $this->assertStringContainsString('/delivery', $llms);
        Setting::put('site.indexing', true);
        $robots = $this->get('/robots.txt')->getContent();
        $this->assertStringContainsString('Disallow: /review/', $robots);
        $this->assertStringContainsString('Sitemap: ', $robots);
        $this->assertStringContainsString('Disallow: /'.config('site.admin_path'), $robots);
    }

    public function test_login_lockout_and_password_change_needs_current_password(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'email' => 'lock@example.com', 'password' => 'right-password-1']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'lock@example.com', 'password' => 'wrong'.$i]);
        }
        // Шестият опит е заключен дори с вярна парола (и от друг IP - ключът е имейлът).
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->post('/login', ['email' => 'LOCK@example.com', 'password' => 'right-password-1'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        \Illuminate\Support\Facades\RateLimiter::clear('login:'.sha1('lock@example.com'));
        $this->post('/login', ['email' => 'lock@example.com', 'password' => 'right-password-1']);
        $this->assertAuthenticatedAs($user);

        $base = ['name' => 'X', 'phone' => '1'];
        $this->post('/account', $base + ['password' => 'new-password-22', 'password_confirmation' => 'new-password-22'])->assertSessionHasErrors('current_password');
        $this->post('/account', $base + ['current_password' => 'nope', 'password' => 'new-password-22', 'password_confirmation' => 'new-password-22'])->assertSessionHasErrors('current_password');
        $this->post('/account', $base + ['current_password' => 'right-password-1', 'password' => 'new-password-22', 'password_confirmation' => 'new-password-22'])->assertSessionHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('new-password-22', $user->fresh()->password));
        $this->assertStringStartsWith('$2y$', $user->fresh()->password); // bcrypt
    }
    /** Всеки текст на Filament има превод на български - иначе в панела излизат ключове като "filament-panels::...". */
    public function test_every_filament_text_has_bulgarian_translation(): void
    {
        $map = ['actions' => 'filament-actions', 'forms' => 'filament-forms', 'infolists' => 'filament-infolists',
            'notifications' => 'filament-notifications', 'panels' => 'filament-panels', 'query-builder' => 'filament-query-builder',
            'schemas' => 'filament-schemas', 'support' => 'filament', 'tables' => 'filament-tables', 'widgets' => 'filament-widgets'];
        app()->setLocale('bg');
        $missing = [];
        foreach ($map as $pkg => $ns) {
            $dir = base_path("vendor/filament/$pkg/resources/lang/en");
            if (! is_dir($dir)) {
                continue;
            }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                $group = substr($file->getPathname(), strlen($dir) + 1, -4);
                foreach (\Illuminate\Support\Arr::dot(require $file->getPathname()) as $key => $text) {
                    $full = "$ns::$group.$key";
                    $bg = trans($full, [], 'bg');
                    if (! is_string($text) || $text === '' || in_array($text, ['ltr', 'GitHub'], true)) {
                        continue;
                    }
                    if ($bg === $full || ($bg === $text && preg_match('/[a-z]{3}/i', $text))) {
                        $missing[] = $full;
                    }
                }
            }
        }
        $this->assertSame([], $missing, 'Липсва превод: '.implode(', ', array_slice($missing, 0, 30)));
    }
    /** Един адрес (www и /index.php водят с 301), публичните страници за нов посетител са без бисквитки, а формата взима свеж CSRF код. */
    public function test_canonical_host_and_cookieless_guest_pages(): void
    {
        $this->seed(\Database\Seeders\DemoSeeder::class);
        config(['app.url' => 'https://pirshestvo.bg']);
        $this->get('https://www.pirshestvo.bg/menu?x=1')->assertStatus(301)->assertRedirect('https://pirshestvo.bg/menu?x=1');
        $this->get('https://pirshestvo.bg/index.php/menu')->assertStatus(301)->assertRedirect('https://pirshestvo.bg/menu');

        $page = $this->get('https://pirshestvo.bg/menu')->assertOk();
        $this->assertSame([], $page->headers->getCookies(), 'Публичната страница слага бисквитки');
        $this->assertStringContainsString('s-maxage', (string) $page->headers->get('Cache-Control'));
        $page->assertSee('for="news-email"', false);

        $this->get('https://pirshestvo.bg/csrf-token')->assertOk()->assertJsonStructure(['token']);
        // Количката и профилът си остават със сесия.
        $this->assertNotSame([], $this->get('https://pirshestvo.bg/cart')->headers->getCookies());
    }

    /** Дългите тирета в настройките стават обикновено "-". */
    public function test_settings_store_plain_hyphen(): void
    {
        \App\Models\Setting::put('contact.hours', "Понеделник – Петък 11:00 до 21:00\nСъбота — Неделя");
        $this->assertSame("Понеделник - Петък 11:00 до 21:00\nСъбота - Неделя", setting('contact.hours'));
    }
    /** Изтекъл CSRF код (419) връща към формата с попълненото и молба да се изпрати пак, вместо страница с грешка. */
    public function test_expired_csrf_returns_to_form_with_message(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')->post('/_proba-csrf', fn () => throw new \Illuminate\Session\TokenMismatchException);
        $this->from('/contacts')->post('/_proba-csrf', ['name' => 'Иван'])
            ->assertRedirect('/contacts')->assertSessionHas('status', __('extra.retry_form'))->assertSessionHasInput('name', 'Иван');
    }
    /** Всяко ограничение на честотата е с име (throttle:N,M,<име>): без име всички маршрути делят един брояч и клиентът получава "Твърде много опити" при поръчка. */
    public function test_every_throttle_has_its_own_name(): void
    {
        $bad = [];
        foreach (\Illuminate\Support\Facades\Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'livewire')) {
                continue; // маршрутите на Livewire са на пакета
            }
            foreach ($route->gatherMiddleware() as $m) {
                if (is_string($m) && str_starts_with($m, 'throttle:') && count(explode(',', substr($m, 9))) < 3 && ! preg_match('/^throttle:[a-z][\w-]*$/i', $m)) {
                    $bad[] = $route->uri().' '.$m;
                }
            }
        }
        $this->assertSame([], array_values(array_unique($bad)), 'Ограничение без име');
    }
    /** Работното време и дружеството от настройките са на езика на страницата: дните се превеждат, името на латиница. */
    public function test_hours_and_company_follow_the_page_language(): void
    {
        $this->assertSame('Monday - Friday 11:00 to 21:00', \App\Support\LocalText::hours('Понеделник – Петък 11:00ч. до 21:00ч.', 'en'));
        $this->assertSame('Samstag und Sonntag 10:00 - 20:00', \App\Support\LocalText::hours('Събота и неделя 10:00 - 20:00', 'de'));
        $this->assertSame('Понеделник - Петък 11:00ч.', \App\Support\LocalText::hours('Понеделник - Петък 11:00ч.', 'bg'));
        $this->assertSame('Dzhu - R EOOD, Sofia, zh.k. Lyulin', \App\Support\LocalText::name('Джу - Р ЕООД, София, ж.к. Люлин', 'en'));
        $this->assertSame('Джу - Р ЕООД', \App\Support\LocalText::name('Джу - Р ЕООД', 'ru'));
    }
    /** Страница от кеша не скрива еднократното съобщение: след запитване за събитие се вижда "Получихме запитването". */
    public function test_flash_message_is_not_hidden_by_page_cache(): void
    {
        $this->seed(DemoSeeder::class);
        \App\Models\Setting::put('site.page_cache', true);
        $this->get('/events')->assertOk(); // в кеша
        $this->withSession(['sent' => true, '_flash' => ['old' => ['sent'], 'new' => []]])->get('/events')->assertOk()->assertSee(__('shop.ev_sent'));
    }
    /** Администратор и редактор не влизат през входа на сайта (там няма двуфакторен код) - само през панела. */
    public function test_staff_cannot_sign_in_through_the_site_login(): void
    {
        $admin = User::create(['name' => 'Админ', 'email' => 'shef@example.com', 'password' => 'parola-12345']);
        $admin->forceFill(['role' => 'admin'])->save();
        $this->post('/login', ['email' => 'shef@example.com', 'password' => 'parola-12345'])->assertRedirect('/'.config('site.admin_path').'/login');
        $this->assertGuest();
        User::create(['name' => 'Клиент', 'email' => 'klient@example.com', 'password' => 'parola-12345']);
        $this->post('/login', ['email' => 'klient@example.com', 'password' => 'parola-12345'])->assertRedirect('/account');
        $this->assertAuthenticated();
    }

    /** Отказана поръчка връща ваучера и кода за отстъпка (веднъж); неплатена поръчка с карта се отказва сама. */
    public function test_cancelled_and_unpaid_orders_release_voucher_and_coupon(): void
    {
        $v = \App\Models\GiftVoucher::create(['amount_cents' => 3000, 'buyer_name' => 'Иван', 'buyer_email' => 'i@example.com', 'status' => 'active', 'expires_at' => now()->addYear()]);
        $coupon = \App\Models\Coupon::where('code', 'PIRSHESTVO10')->first();
        $p = Product::where('slug', 'goliamo-plato')->first();
        $this->post('/cart/add', ['product' => $p->id, 'qty' => 1]);
        $this->post('/cart/coupon', ['code' => 'PIRSHESTVO10']);
        $this->post('/cart/coupon', ['code' => $v->code]);
        $this->post('/checkout', $this->orderData())->assertSessionHasNoErrors();
        $order = Order::latest('id')->first();
        $this->assertSame(0, $v->fresh()->balance_cents);
        $this->assertSame(1, $coupon->fresh()->used_count);

        $order->update(['status' => 'cancelled']);
        $this->assertSame(3000, $v->fresh()->balance_cents);
        $this->assertSame('active', $v->fresh()->status);
        $this->assertSame(0, $coupon->fresh()->used_count);
        $order->update(['status' => 'new']);
        $order->update(['status' => 'cancelled']);
        $this->assertSame(3000, $v->fresh()->balance_cents, 'Ваучерът се връща само веднъж');

        $card = Order::create(['number' => 'K1', 'name' => 'A', 'email' => 'a@example.com', 'phone' => '1', 'delivery_method' => 'pickup', 'delivery_date' => now()->addDays(3),
            'delivery_slot' => '10:00-12:00', 'subtotal_cents' => 5000, 'total_cents' => 5000, 'payment_method' => 'card']);
        $this->artisan('orders:expire-unpaid');
        $this->assertSame('new', $card->fresh()->status, 'Нова поръчка още чака плащането');
        Order::whereKey($card->id)->update(['updated_at' => now()->subHours(4)]);
        $this->artisan('orders:expire-unpaid');
        $this->assertSame('cancelled', $card->fresh()->status);
    }

    /** Неплатена поръчка с карта има бутон "Платете сега"; платената и отказаната нямат. */
    public function test_unpaid_card_order_can_be_paid_again(): void
    {
        \App\Models\Setting::put('pay.card', true);
        \App\Models\Setting::put('pay.stripe_secret', encrypt('sk_test_x'));
        $order = Order::create(['number' => 'K2', 'name' => 'A', 'email' => 'a@example.com', 'phone' => '1', 'delivery_method' => 'pickup', 'delivery_date' => now()->addDays(3),
            'delivery_slot' => '10:00-12:00', 'subtotal_cents' => 5000, 'total_cents' => 5000, 'payment_method' => 'card']);
        $order = $order->fresh();
        $this->get($order->url())->assertOk()->assertSee('/order/K2/pay?k='.$order->accessKey(), false)->assertSee(__('shop.done_pay_hint'))->assertDontSee('a@example.com');
        $this->get($order->url('en'))->assertOk()->assertSee('Pay now');
        $this->post('/order/K2/pay')->assertNotFound();
        $this->post('/order/K2/pay?k=wrong')->assertNotFound();

        $order->update(['payment_status' => 'paid']);
        $this->get($order->url())->assertOk()->assertDontSee('/order/K2/pay', false);
        $this->post('/order/K2/pay?k='.$order->accessKey())->assertRedirect($order->url());

        $order->update(['payment_status' => 'pending', 'status' => 'cancelled']);
        $this->get($order->url())->assertOk()->assertDontSee('/order/K2/pay', false)->assertSee(__('shop.done_cancelled'));
    }

    /** Код "само за първа поръчка" не важи при втора поръчка със същия имейл. */
    public function test_first_order_coupon_is_refused_on_a_second_order(): void
    {
        \App\Models\Coupon::create(['code' => 'PARVA', 'type' => 'percent', 'value' => 10, 'first_order_only' => true]);
        $p = Product::where('slug', 'goliamo-plato')->first();
        $this->post('/cart/add', ['product' => $p->id, 'qty' => 1]);
        $this->post('/cart/coupon', ['code' => 'PARVA']);
        $this->post('/checkout', $this->orderData())->assertSessionHasNoErrors();
        $this->assertSame('PARVA', Order::latest('id')->first()->coupon_code);

        $this->post('/cart/add', ['product' => $p->id, 'qty' => 1]);
        $this->post('/cart/coupon', ['code' => 'PARVA']);
        $this->post('/checkout', $this->orderData())->assertSessionHasErrors('cart');
        $this->assertSame(1, Order::count());
    }

    /** Отписване с едно натискане от пощата (POST без CSRF) и адрес, който услугата за карти не намери веднъж, не остава "ненамерен". */
    public function test_one_click_unsubscribe_and_geo_failures_are_not_remembered(): void
    {
        $sub = \App\Models\NewsletterSubscriber::create(['email' => 'a@example.com', 'locale' => 'en', 'token' => 'tok-one-click', 'confirmed_at' => now()]);
        $this->post('/en/newsletter/unsubscribe/tok-one-click', ['List-Unsubscribe' => 'One-Click'])->assertOk();
        $this->assertNotNull($sub->fresh()->unsubscribed_at);

        \Illuminate\Support\Facades\Http::fake(['nominatim.openstreetmap.org/*' => \Illuminate\Support\Facades\Http::sequence()
            ->push('', 503)->push('', 503)
            ->push([['lat' => '42.6950', 'lon' => '23.3250', 'display_name' => 'ул. Проба 1, София']])]);
        $this->assertNull(\App\Support\Geo::geocode('ул. Проба 1'));
        $this->assertNotNull(\App\Support\Geo::geocode('ул. Проба 1'), 'Грешка на услугата не се помни');
    }

    /** Микроданните са на езика на страницата и продуктът носи доставка и правило за връщане. */
    public function test_schema_follows_language_and_product_has_shipping(): void
    {
        $p = Product::where('slug', 'goliamo-plato')->first();
        $en = $this->get('/en/p/'.$p->slug)->assertOk()->getContent();
        $this->assertStringContainsString('"brand":{"@type":"Brand","name":"Pirshestvo"}', $en);
        $this->assertStringContainsString('OfferShippingDetails', $en);
        $this->assertStringContainsString('MerchantReturnNotPermitted', $en);
        $this->assertStringContainsString('"addressLocality":"Sofia"', $this->get('/en')->getContent());
        $this->assertStringContainsString('"addressLocality":"София"', $this->get('/')->getContent());
        $this->get('/')->assertSee('og:locale:alternate', false);
    }
}
