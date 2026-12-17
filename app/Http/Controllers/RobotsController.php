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
            $body = "User-agent: *\nDisallow: /\n";
        } else {
            $body = "User-agent: *\n";
            foreach (Lang::codes() as $l) {
                $p = Lang::isDefault($l) ? '' : '/'.$l;
                foreach (['cart', 'checkout', 'order', 'account', 'login', 'register', 'forgot-password', 'reset-password'] as $path) {
                    $body .= "Disallow: $p/$path\n";
                }
            }
            // Филтрите и подредбата не се обхождат - не създават отделни страници.
            $body .= "Disallow: /*?*diet\nDisallow: /*?*sort=\n";
            $body .= "\nSitemap: ".url('/sitemap.xml')."\n";
        }

        return response($body)->header('Content-Type', 'text/plain; charset=utf-8');
    }

    public function sitemap()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        foreach (Seo::sitemap() as $alts) {
            foreach ($alts as $url) {
                $xml .= '<url><loc>'.e($url).'</loc>';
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
        $t = '# '.config('site.brand')."\n\n> ".__('shop.meta_desc')."\n\n## ".__('shop.footer_orders')."\n";
        foreach (['menu' => 'nav_menu', 'events' => 'nav_events', 'office' => 'nav_office', 'contacts' => 'nav_contacts'] as $r => $k) {
            $t .= '- ['.__('shop.'.$k).']('.lr($r).")\n";
        }
        $t .= "\n## ".__('shop.menu_title')."\n";
        foreach (Category::where('is_active', true)->orderBy('sort_order')->get() as $c) {
            $t .= '- ['.$c->tr('name').']('.lr('category', $c->slug).")\n";
        }
        $t .= "\n## ".__('shop.footer_info')."\n";
        foreach (\App\Models\Page::where('is_active', true)->orderBy('sort_order')->get() as $p) {
            $t .= '- ['.$p->tr('title').']('.lr('page', $p->slug).")\n";
        }

        return response($t)->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
