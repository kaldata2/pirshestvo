<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\Lang;
use App\Support\Seo;

/** robots.txt, sitemap.xml и llms.txt - събират се сами от съдържанието. */
class RobotsController extends Controller
{
    public function __invoke()
    {
        if (! setting('site.indexing', false)) {
            // Преди пускането: Google трябва да може да влезе, за да види "noindex" и да махне вече
            // индексираните страници. Забрана в robots.txt го спира и страницата остава в Google.
            $body = "User-agent: *\nDisallow: /".trim((string) config('site.admin_path'), '/')."\n";
        } else {
            $body = "User-agent: *\n";
            foreach (Lang::codes() as $l) {
                $p = Lang::isDefault($l) ? '' : '/'.$l;
                // Само адреси без страница за Google (лични връзки с код, служебни заявки). Количката, поръчката, входът
                // и филтрите НЕ се забраняват тук: те са с "noindex" и Google трябва да може да го види, иначе ги
                // показва като "Индексирана въпреки блокирането от robots.txt".
                foreach (['order/', 'account', 'review/', 'gift-voucher/', 'newsletter/', 'delivery/check'] as $path) {
                    $body .= "Disallow: $p/$path\n";
                }
            }
            $body .= "Disallow: /csrf-token\n";
            $body .= 'Disallow: /'.trim((string) config('site.admin_path'), '/')."\n";
            $body .= "\nSitemap: ".url('/sitemap.xml')."\n";
        }

        return response($body)->header('Content-Type', 'text/plain; charset=utf-8');
    }

    public function sitemap()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        foreach (Seo::sitemap() as $row) {
            $alts = $row['alts'];
            foreach ($alts as $url) {
                $xml .= '<url><loc>'.e($url).'</loc>'.($row['lastmod'] ? '<lastmod>'.$row['lastmod'].'</lastmod>' : '');
                foreach ($alts as $l => $alt) {
                    $xml .= '<xhtml:link rel="alternate" hreflang="'.$l.'" href="'.e($alt).'"/>';
                }
                $xml .= '<xhtml:link rel="alternate" hreflang="x-default" href="'.e($alts[Lang::default()]).'"/></url>'."\n";
            }
        }

        return response($xml.'</urlset>')->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function llms()
    {
        app()->setLocale(Lang::default());
        $line = fn (string $name, string $url, ?string $note = null) => '- ['.$name.']('.$url.')'.($note ? ': '.$note : '')."\n";
        $t = '# '.config('site.brand')."\n\n> ".__('shop.meta_desc')."\n\n";
        $t .= __('seo.home_desc')."\n\n";
        $t .= "## ".__('shop.footer_orders')."\n";
        $t .= $line(__('shop.nav_menu'), lr('menu'));
        $t .= $line(__('extra.pkg_title'), lr('packages'), __('extra.pkg_lead'));
        $t .= $line(__('shop.nav_events'), lr('events'));
        $t .= $line(__('shop.nav_office'), lr('office'));
        $t .= $line(__('extra.nav_voucher'), lr('voucher'));
        $t .= $line(__('extra.dz_title'), lr('delivery'), __('extra.dz_lead'));
        $t .= "\n## ".__('shop.menu_title')."\n";
        foreach (Category::where('is_active', true)->orderBy('sort_order')->get() as $c) {
            $t .= $line($c->tr('name'), lr('category', $c->slug));
        }
        $packages = \App\Models\Package::active()->orderBy('sort_order')->get();
        if ($packages->isNotEmpty()) {
            $t .= "\n## ".__('extra.pkg_title')."\n";
            foreach ($packages as $p) {
                $t .= $line($p->tr('name'), lr('package', $p->slug), __('extra.per_person', ['sum' => $p->price()]));
            }
        }
        $t .= "\n## ".__('extra.nav_about')."\n";
        $t .= $line(__('extra.nav_reviews'), lr('reviews'));
        $t .= $line(__('extra.nav_gallery'), lr('gallery'));
        $t .= $line(__('shop.nav_contacts'), lr('contacts'), trim(implode(', ', array_filter([setting('contact.email'), setting('contact.phone')]))));
        $t .= "\n## ".__('shop.footer_info')."\n";
        foreach (\App\Models\Page::where('is_active', true)->orderBy('sort_order')->get() as $p) {
            $t .= $line($p->tr('title'), lr('page', $p->slug));
        }
        $t .= "\n## ".__("extra.lang_versions")."\n";
        foreach (Lang::all() as $code => $lang) {
            $t .= $line($lang['name'], lr('home', [], $code));
        }

        return response($t)->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
