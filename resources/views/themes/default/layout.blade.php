@php($langs = collect(\App\Support\Lang::all())->only(array_merge([\App\Support\Lang::default()], (array) setting('site.languages', \App\Support\Lang::codes()))))
@php($phone = setting('contact.phone'))
@php($announce = (array) setting('mkt.announcement', []))
@php($announceText = $announce[app()->getLocale()] ?? ($announce['en'] ?? ($announce['bg'] ?? null)))
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@php($brandName = brand())
@php($pageTitle = trim(View::hasSection('meta_title') ? View::getSection('meta_title') : (View::hasSection('title') ? View::getSection('title') : '')))
{{-- Дълго заглавие остава без името на марката, за да не го реже Google. --}}
@php($pageTitle = \Illuminate\Support\Str::limit(html_entity_decode($pageTitle, ENT_QUOTES), 70, '...'))
@php($fullTitle = $pageTitle === '' ? __('shop.meta_title') : (mb_strlen($pageTitle.' - '.$brandName) > 65 ? $pageTitle : $pageTitle.' - '.$brandName))
@php($metaDesc = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode(View::hasSection('description') ? View::getSection('description') : __('shop.meta_desc'), ENT_QUOTES)))), 158, '...'))
<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $metaDesc }}">
@if (! setting('site.indexing', false))<meta name="robots" content="noindex, nofollow">@elseif (request()->hasAny(['diet', 'sort']) || View::hasSection('noindex'))<meta name="robots" content="noindex, follow">@endif
{{-- Втората и следващите страници на списък са отделни страници: каноничният им адрес е със своя номер. --}}
@php($canonical = url()->current().((int) request()->query('page') > 1 ? '?page='.(int) request()->query('page') : ''))
<link rel="canonical" href="{{ $canonical }}">
@foreach ($langs as $code => $l)<link rel="alternate" hreflang="{{ $code }}" href="{{ \App\Support\Lang::switchUrl($code) }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{ \App\Support\Lang::switchUrl(\App\Support\Lang::default()) }}">
<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:site_name" content="{{ brand() }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $metaDesc }}">
<meta property="og:url" content="{{ $canonical }}">
@php($ogImage = \App\Support\ShareImage::url(trim($__env->yieldContent('og_image')) ?: null))
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:secure_url" content="{{ $ogImage }}">
<meta property="og:image:type" content="{{ str_ends_with($ogImage, '.png') ? 'image/png' : 'image/jpeg' }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
@php($ogLocales = ['bg' => 'bg_BG', 'en' => 'en_GB', 'de' => 'de_DE', 'fr' => 'fr_FR', 'ru' => 'ru_RU', 'uk' => 'uk_UA', 'tr' => 'tr_TR'])
<meta property="og:locale" content="{{ $ogLocales[app()->getLocale()] ?? app()->getLocale() }}">
@foreach ($langs as $code => $l)@if ($code !== app()->getLocale() && isset($ogLocales[$code]))<meta property="og:locale:alternate" content="{{ $ogLocales[$code] }}">
@endif @endforeach
<meta property="og:image:alt" content="{{ $fullTitle }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $metaDesc }}">
<meta name="twitter:image" content="{{ $ogImage }}">
<meta name="twitter:image:alt" content="{{ $fullTitle }}">
@yield('meta_extra')
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="alternate icon" href="/favicon.ico">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
@if ($gsc = setting('analytics.gsc'))<meta name="google-site-verification" content="{{ $gsc }}">@endif
@yield('schema')
<meta name="theme-color" content="#0E1D18">
<script>try{var t=localStorage.getItem('pir-theme')||@json((string) setting('site.theme_mode', 'dark'));if(t==='auto')t=matchMedia('(prefers-color-scheme: light)').matches?'light':'dark';document.documentElement.dataset.theme=t}catch(e){}</script>
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>window.pirQ=window.pirQ||[];window.pirTrack=function(e,p){pirQ.push([e,p||{}])};</script>
<link rel="preload" href="/fonts/manrope-cyrillic-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/fonts/fonts.css?v=1">
@php($css = 'themes/'.$theme.'/site'.(@filemtime(public_path('themes/'.$theme.'/site.min.css')) >= @filemtime(public_path('themes/'.$theme.'/site.css')) ? '.min' : '').'.css')
<link rel="stylesheet" href="{{ asset($css) }}?v={{ @filemtime(public_path($css)) }}">
</head>
<body>
<a href="#main" class="skip">{{ __('shop.skip') }}</a>
@if ($announceText)<div class="announce">{{ $announceText }}</div>@endif
<div class="langbar" id="langbar" hidden>
  <div class="wrap langbar-in"><span id="langbar-text"></span><span class="langbar-btns"><a class="btn btn-gold btn-sm" id="langbar-go" href="#"></a><button type="button" class="btn btn-line btn-sm" id="langbar-x" aria-label="{{ __('shop.close') }}">×</button></span></div>
</div>
<header class="hdr">
  <div class="wrap hdr-in">
    <button type="button" class="burger" aria-label="{{ __('shop.open_menu') }}" data-open="drawer">@include('theme::partials.icon', ['name' => 'menu'])</button>
    <a href="{{ lr('home') }}" class="brand" aria-label="{{ brand() }}">@include('partials.logo')</a>
    <nav class="nav" aria-label="{{ __('extra.nav_main') }}">
      {{-- Вариант А (одобрен 18.12.2026): две падащи менюта, горе само 4 думи. --}}
      <div class="dd nav-dd">
        <button type="button" data-dd aria-haspopup="true" @class(['on' => request()->routeIs('*.menu', '*.category', '*.product', '*.packages', '*.package', '*.voucher*')])>{{ __('shop.nav_menu') }}<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>
        <div class="dd-menu">
          <a href="{{ lr('menu') }}" @class(['on' => request()->routeIs('*.menu', '*.category', '*.product')])>{{ __('extra.nav_all_products') }}</a>
          <a href="{{ lr('packages') }}" @class(['on' => request()->routeIs('*.packages', '*.package')])>{{ __('extra.pkg_title') }}</a>
          <a href="{{ lr('voucher') }}" @class(['on' => request()->routeIs('*.voucher*')])>{{ __('extra.nav_voucher') }}</a>
        </div>
      </div>
      <a href="{{ lr('events') }}" @class(['on' => request()->routeIs('*.events')])>{{ __('shop.nav_events') }}</a>
      <a href="{{ lr('office') }}" @class(['on' => request()->routeIs('*.office')])>{{ __('shop.nav_office') }}</a>
      <div class="dd nav-dd">
        <button type="button" data-dd aria-haspopup="true" @class(['on' => request()->routeIs('*.gallery', '*.album', '*.reviews', '*.delivery', '*.contacts')])>{{ __('extra.nav_about') }}<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>
        <div class="dd-menu">
          <a href="{{ lr('gallery') }}" @class(['on' => request()->routeIs('*.gallery', '*.album')])>{{ __('extra.nav_gallery') }}</a>
          <a href="{{ lr('reviews') }}" @class(['on' => request()->routeIs('*.reviews')])>{{ __('extra.nav_reviews') }}</a>
          <a href="{{ lr('delivery') }}" @class(['on' => request()->routeIs('*.delivery')])>{{ __('extra.dz_title') }}</a>
          <a href="{{ lr('contacts') }}" @class(['on' => request()->routeIs('*.contacts')])>{{ __('shop.nav_contacts') }}</a>
        </div>
      </div>
    </nav>
    <div class="hdr-right">
      <button type="button" class="theme-btn" data-theme-toggle aria-label="{{ __('extra.theme_toggle') }}" title="{{ __('extra.theme_toggle') }}"><svg class="moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg><svg class="sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M4.6 4.6l1.4 1.4M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4L6 18M18 6l1.4-1.4"/></svg></button>
      <div class="dd">
        <button type="button" class="langbtn" aria-label="{{ __('shop.language') }}" data-dd>{!! flag(app()->getLocale()) !!}<span>{{ strtoupper(app()->getLocale()) }}</span></button>
        <div class="dd-menu">
          @foreach ($langs as $code => $l)
            <a href="{{ \App\Support\Lang::switchUrl($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" @class(['on' => $code === app()->getLocale()])>{!! flag($code) !!}{{ $l['name'] }}</a>
          @endforeach
        </div>
      </div>
      <a href="{{ auth()->check() ? lr('account') : lr('login') }}" class="cart acc" aria-label="{{ __('shop.account') }}">@include('theme::partials.icon', ['name' => 'user'])</a>
      <a href="{{ lr('cart') }}" class="cart" aria-label="{{ __('shop.cart') }}">@include('theme::partials.icon', ['name' => 'cart'])<span class="badge" id="cart-count" @if (! $cartCount) hidden @endif>{{ $cartCount }}</span></a>
    </div>
  </div>
</header>
<div class="drawer" id="drawer" hidden>
  <div class="drawer-in">
    <div class="drawer-top"><span class="brand small">@include('partials.logo', ['tag' => false])</span><button type="button" class="icon-btn" data-close="drawer" aria-label="{{ __('shop.close') }}">×</button></div>
    <span class="drawer-g">{{ __('shop.footer_orders') }}</span>
    <a href="{{ lr('menu') }}">{{ __('shop.nav_menu') }}</a>
    <a href="{{ lr('packages') }}">{{ __('extra.pkg_title') }}</a>
    <a href="{{ lr('events') }}">{{ __('shop.nav_events') }}</a>
    <a href="{{ lr('office') }}">{{ __('shop.nav_office') }}</a>
    <a href="{{ lr('voucher') }}">{{ __('extra.nav_voucher') }}</a>
    <span class="drawer-g">{{ __('extra.nav_about') }}</span>
    <a href="{{ lr('gallery') }}">{{ __('extra.nav_gallery') }}</a>
    <a href="{{ lr('reviews') }}">{{ __('extra.nav_reviews') }}</a>
    <a href="{{ lr('delivery') }}">{{ __('extra.dz_title') }}</a>
    <a href="{{ lr('contacts') }}">{{ __('shop.nav_contacts') }}</a>
    <a href="{{ auth()->check() ? lr('account') : lr('login') }}">{{ auth()->check() ? __('shop.account') : __('shop.login') }}</a>
    @if ($phone)<a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="btn btn-gold">{{ $phone }}</a>@endif
  </div>
</div>
<main id="main">
@if (session('status'))<div class="wrap"><div class="flash" role="status">{{ session('status') }}</div></div>@endif
@if (session('error'))<div class="wrap"><div class="flash flash-bad" role="alert">{{ session('error') }}</div></div>@endif
@yield('content')
</main>
<section class="news">
  <div class="wrap news-in">
    <div><h2>{{ __('shop.newsletter_title') }}</h2>
    <p class="muted">{{ (int) setting('mkt.newsletter_discount', 0) > 0 ? __('shop.newsletter_text', ['percent' => setting('mkt.newsletter_discount', 0)]) : __('shop.newsletter_plain') }}</p></div>
    @if (session('newsletter'))
      <div class="flash">{{ session('newsletter') }}</div>
    @else
      <form method="post" action="{{ lr('newsletter') }}" class="news-form">@csrf
        <input type="hidden" name="source" value="footer"><input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <label for="news-email" class="sr-only">{{ __('shop.email') }}</label><input type="email" id="news-email" name="email" required placeholder="{{ __('shop.email') }}" class="input" autocomplete="email">
        <button class="btn btn-gold">{{ __('shop.newsletter_btn') }}</button>
      </form>
    @endif
  </div>
</section>
<footer class="ftr">
  <div class="wrap ftr-in">
    <div class="ftr-col"><span class="brand small">@include('partials.logo', ['tag' => false])</span><span>{{ __('shop.tagline') }}</span>@include('theme::partials.social')</div>
    <div class="ftr-col"><strong>{{ __('shop.footer_orders') }}</strong><a href="{{ lr('menu') }}">{{ __('shop.nav_menu') }}</a><a href="{{ lr('packages') }}">{{ __('extra.pkg_title') }}</a><a href="{{ lr('events') }}">{{ __('shop.nav_events') }}</a><a href="{{ lr('office') }}">{{ __('shop.nav_office') }}</a><a href="{{ lr('voucher') }}">{{ __('extra.nav_voucher') }}</a></div>
    <div class="ftr-col"><strong>{{ __('shop.footer_info') }}</strong>@foreach ($footerPages as $fp)<a href="{{ lr('page', $fp->slug) }}">{{ $fp->tr('title') }}</a>@endforeach</div>
    <div class="ftr-col"><strong>{{ __('extra.nav_about') }}</strong><a href="{{ lr('gallery') }}">{{ __('extra.nav_gallery') }}</a><a href="{{ lr('reviews') }}">{{ __('extra.nav_reviews') }}</a><a href="{{ lr('delivery') }}">{{ __('extra.dz_title') }}</a></div>
    <div class="ftr-col"><strong>{{ __('shop.nav_contacts') }}</strong>@if ($phone)<a href="tel:{{ preg_replace('/\s+/', '', $phone) }}">{{ $phone }}</a>@endif @if ($m = setting('contact.email'))<a href="mailto:{{ $m }}">{{ $m }}</a>@endif@if (setting('contact.hours'))<span>{!! implode('<br>', array_map('e', \App\Support\Hours::lines())) !!}</span>@endif</div>
  </div>
  @if (setting('company.name'))
  @php($legalParts = array_filter([\App\Support\LocalText::name(setting('company.name')), setting('company.eik') ? __('shop.eik').' '.setting('company.eik') : null, setting('company.vat') ? __('shop.vat').' '.setting('company.vat') : null, trim(\App\Support\LocalText::name(setting('company.address')), " ,"), setting('contact.email')]))
  <div class="wrap legal"><span>{{ implode(', ', $legalParts) }}.</span> <span>{{ __('shop.supervisor') }}</span></div>
  @endif
</footer>
@php($ga = setting('analytics.ga_id'))
@php($px = setting('analytics.meta_pixel'))
@if ($ga || $px)
<div class="consent" id="consent" hidden role="dialog" aria-label="{{ __('shop.cookies_title') }}">
  <p>{{ __('shop.cookies_text') }} <a href="{{ lr('page', 'cookies') }}">{{ __('shop.cookies_more') }}</a></p>
  <div class="consent-btns"><button type="button" class="btn btn-gold btn-sm" data-consent="yes">{{ __('shop.cookies_yes') }}</button><button type="button" class="btn btn-gold btn-sm" data-consent="no">{{ __('shop.cookies_no') }}</button></div>
</div>
<script>
// Статистика (Google Analytics) и Meta пиксел се зареждат само след "Приемам". Събитията от страниците чакат в pirQ.
(function(){var ga=@json($ga),px=@json($px),cur=@json(config('site.currency.code')),box=document.getElementById('consent'),k='pir-consent';
  var gaNames={ViewContent:'view_item',AddToCart:'add_to_cart',InitiateCheckout:'begin_checkout',Purchase:'purchase'};
  function send(e,p){var v=p.value!=null?+p.value:undefined;
    if(window.fbq)fbq('track',e,{value:v,currency:cur,content_ids:p.id?[String(p.id)]:undefined,content_name:p.name,content_type:'product',num_items:p.qty},p.event_id?{eventID:p.event_id}:undefined);
    if(window.gtag&&gaNames[e])gtag('event',gaNames[e],{value:v,currency:cur,transaction_id:p.event_id,items:p.id?[{item_id:String(p.id),item_name:p.name,quantity:p.qty||1}]:undefined})}
  function load(){
    if(ga){var s=document.createElement('script');s.async=true;s.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(ga);document.head.appendChild(s);
      window.dataLayer=window.dataLayer||[];window.gtag=function(){dataLayer.push(arguments)};gtag('js',new Date());gtag('config',ga,{anonymize_ip:true})}
    if(px){!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
      fbq('init',px);fbq('track','PageView')}
    var q=window.pirQ||[];window.pirQ=[];window.pirTrack=send;q.forEach(function(x){send(x[0],x[1])})}
  var v=null;try{v=localStorage.getItem(k)}catch(e){}
  if(v==='yes')load();else if(v!=='no')box.hidden=false;
  box.querySelectorAll('[data-consent]').forEach(function(b){b.addEventListener('click',function(){try{localStorage.setItem(k,b.dataset.consent)}catch(e){}box.hidden=true;if(b.dataset.consent==='yes')load()})});
})();
</script>
@endif
<div class="toast" id="toast" hidden><span id="toast-text"></span><a href="{{ lr('cart') }}" class="btn btn-gold btn-sm">{{ __('shop.view_cart') }}</a></div>
<script>
(function(){
  // Падащо меню за език
  document.querySelectorAll('[data-dd]').forEach(b=>b.addEventListener('click',e=>{e.stopPropagation();const d=b.parentNode;document.querySelectorAll('.dd.open').forEach(o=>{if(o!==d)o.classList.remove('open')});d.classList.toggle('open');b.setAttribute('aria-expanded',d.classList.contains('open'))}));
  document.addEventListener('click',()=>document.querySelectorAll('.dd.open').forEach(d=>d.classList.remove('open')));
  // Странично меню на телефон
  document.querySelectorAll('[data-open]').forEach(b=>b.addEventListener('click',()=>{const d=document.getElementById(b.dataset.open);d.hidden=false;document.body.style.overflow='hidden'}));
  document.querySelectorAll('[data-close]').forEach(b=>b.addEventListener('click',()=>{const d=document.getElementById(b.dataset.close);d.hidden=true;document.body.style.overflow=''}));
  document.querySelectorAll('.drawer,.sheet').forEach(d=>d.addEventListener('click',e=>{if(e.target===d){d.hidden=true;document.body.style.overflow=''}}));
  // Esc затваря менютата; бутонът се заключва, докато формата се изпраща.
  document.addEventListener('keydown',e=>{if(e.key==='Escape'){document.querySelectorAll('.dd.open').forEach(d=>d.classList.remove('open'));document.querySelectorAll('.drawer,.sheet,.dp-pop').forEach(d=>{d.hidden=true});document.body.style.overflow=''}});
  // Страницата може да е от кеша и без бисквитки: преди първото изпращане взимаме свеж CSRF код (това отваря сесията).
  let fresh=false;window.pirTok=async()=>{if(!fresh){try{const r=await fetch('/csrf-token',{credentials:'same-origin',headers:{'Accept':'application/json'}});const t=(await r.json()).token;document.querySelector('meta[name=csrf-token]').content=t;document.querySelectorAll('input[name=_token]').forEach(i=>i.value=t);fresh=true}catch(e){}}return document.querySelector('meta[name=csrf-token]').content};
  document.querySelectorAll('form[method=post]:not([data-add]),form[method=POST]:not([data-add])').forEach(f=>f.addEventListener('submit',async e=>{if(fresh||e.defaultPrevented)return;e.preventDefault();const sb=e.submitter;await pirTok();if(sb&&sb.name){const h=document.createElement('input');h.type='hidden';h.name=sb.name;h.value=sb.value;f.appendChild(h)}HTMLFormElement.prototype.submit.call(f)}));
  document.querySelectorAll('form:not([data-add])').forEach(f=>f.addEventListener('submit',()=>setTimeout(()=>f.querySelectorAll('button:not([type=button])').forEach(b=>b.disabled=true),0)));
  // Добавяне в количката без презареждане
  const tok0=()=>pirTok();
  document.querySelectorAll('form[data-add]').forEach(f=>f.addEventListener('submit',async e=>{
    e.preventDefault();const btn=f.querySelector('button');btn.disabled=true;
    try{const r=await fetch(f.action,{method:'POST',headers:{'X-CSRF-TOKEN':await tok0(),'Accept':'application/json'},body:new FormData(f)});const j=await r.json();
      const c=document.getElementById('cart-count');c.textContent=j.count;c.hidden=false;
      const t=document.getElementById('toast');document.getElementById('toast-text').textContent=j.message;if(f.dataset.track)pirTrack('AddToCart',JSON.parse(f.dataset.track));t.hidden=false;clearTimeout(window._tt);window._tt=setTimeout(()=>t.hidden=true,4000);
    }catch(err){f.submit()}btn.disabled=false;
  }));
  // Лента "страницата я има на вашия език" - без автоматично пренасочване.
  const langs={!! json_encode(collect($langs)->map(fn ($l, $c) => ['url' => \App\Support\Lang::switchUrl($c)]), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
  const offers={!! json_encode(collect($langs)->map(fn ($l, $c) => ['text' => __('shop.offer_lang', [], $c), 'btn' => __('shop.offer_lang_btn', [], $c)]), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
  const cur='{{ app()->getLocale() }}';
  try{const want=(navigator.languages||[navigator.language]).map(x=>x.slice(0,2).toLowerCase()).find(x=>langs[x]);
    if(want&&want!==cur&&!localStorage.getItem('langbar-x')){document.getElementById('langbar-text').textContent=offers[want].text;const g=document.getElementById('langbar-go');g.textContent=offers[want].btn;g.href=langs[want].url;document.getElementById('langbar').hidden=false}
    document.getElementById('langbar-x').onclick=()=>{document.getElementById('langbar').hidden=true;localStorage.setItem('langbar-x','1')};
  }catch(e){}
})();
</script>
<script>
/* Грешка до полето: намира полето по име (и a.b като a[b]), отбелязва го и слага текста под него. */
document.querySelectorAll('[data-errs]').forEach(box=>{box.querySelectorAll('[data-field]').forEach(p=>{const f=p.dataset.field,n=f.includes('.')?f.replace(/\.(\w+)/g,'[$1]'):f;
const el=document.querySelector('[name="'+n+'"]')||document.querySelector('[name="'+n+'[]"]');if(!el||el.type==='hidden')return;
el.setAttribute('aria-invalid','true');const s=document.createElement('span');s.className='ferr';s.textContent=p.textContent;
const host=el.closest('.check,.tile,.tiles,.rate-in')||el;(host.closest('label.fld')||host).insertAdjacentElement(host.closest('label.fld')?'beforeend':'afterend',s);p.remove()});
if(!box.querySelector('[data-field]'))box.hidden=true;const first=document.querySelector('[aria-invalid="true"]');if(first){first.focus({preventScroll:true});first.scrollIntoView({block:'center'})}});
</script>
<script>document.querySelectorAll('[data-theme-toggle]').forEach(b=>b.addEventListener('click',()=>{const t=document.documentElement.dataset.theme==='light'?'dark':'light';document.documentElement.dataset.theme=t;try{localStorage.setItem('pir-theme',t)}catch(e){}}));</script>
@stack('scripts')
</body>
</html>
