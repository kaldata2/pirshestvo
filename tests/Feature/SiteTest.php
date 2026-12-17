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
        $this->get('/nyama-takava')->assertNotFound();
    }

    public function test_seo_files(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
        Setting::put('site.indexing', true);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:')->assertSee('Disallow: /*?*sort=');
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
        $this->get('/order/'.$order->number)->assertOk();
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
        $this->get('/order/'.$order->number)->assertOk();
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
        foreach (['', '/products', '/products/create', '/categories', '/orders', '/event-inquiries', '/coupons', '/newsletter-subscribers', '/pages', '/messages', '/errors', '/reviews', '/gallery', '/gallery/create', '/campaigns', '/campaigns/create', '/vouchers', '/vouchers/create'] as $u) {
            $this->actingAs($editor)->get($path.$u)->assertOk();
        }
        foreach (['/settings', '/users', '/delivery-zones'] as $u) {
            $this->actingAs($editor)->get($path.$u)->assertForbidden();
        }
        $admin = $mk('admin');
        $this->flushSession(); // друг потребител в същия тест
        foreach (['/settings', '/users', '/users/create', '/delivery-zones', '/products/'.Product::first()->id.'/edit'] as $u) {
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
        $product = Product::first();
        foreach (['bg' => '', 'de' => '/de'] as $lang => $prefix) {
            $titles = [];
            foreach (['', '/menu', '/menu/'.$product->category->slug, '/p/'.$product->slug, '/events', '/office', '/contacts', '/reviews', '/gallery', '/gift-voucher'] as $path) {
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
}
