@extends('theme::layout')
@section('meta_title', __('seo.home_title'))
@section('description', __('seo.home_desc'))

@section('schema'){!! \App\Support\Seo::organization() !!}@endsection

@section('content')
<section class="wrap hero">
  <div class="hero-text">
    <span class="eyebrow">{{ __('shop.hero_eyebrow') }}</span>
    <h1>{{ __('shop.hero_title') }}</h1>
    <p class="lead">{{ __('shop.hero_lead') }}</p>
    <div class="btns">
      <a href="{{ lr('menu') }}" class="btn btn-gold">{{ __('shop.hero_order') }}</a>
      <a href="{{ lr('events') }}" class="btn btn-line">{{ __('shop.hero_offer') }}</a>
    </div>
    <ul class="perks">
      <li>@include('theme::partials.icon', ['name' => 'truck', 'size' => 18]){{ __('shop.perk_delivery') }}</li>
      <li>@include('theme::partials.icon', ['name' => 'leaf', 'size' => 18]){{ __('shop.perk_allergens') }}</li>
      <li>@include('theme::partials.icon', ['name' => 'doc', 'size' => 18]){{ __('shop.perk_invoice') }}</li>
    </ul>
  </div>
  @php($heroImg = setting('site.hero_image') ? asset('storage/'.setting('site.hero_image')) : (is_file(storage_path('app/public/demo/hero.jpg')) ? asset('storage/demo/hero.jpg') : $featured->first()?->imageUrl()))
  <div class="hero-photo">@if ($heroImg)<img src="{{ $heroImg }}" alt="{{ __('shop.tagline') }}" fetchpriority="high">@endif</div>
</section>

<section class="wrap grid3 paths">
  @foreach ([['plate', 'platters', 'menu'], ['glass', 'events', 'events'], ['case', 'office', 'office']] as [$icon, $key, $route])
  <a href="{{ lr($route) }}" class="card path">
    <span class="ico">@include('theme::partials.icon', ['name' => $icon])</span>
    <h3>{{ __('shop.path_'.$key) }}</h3>
    <p>{{ __('shop.path_'.$key.'_text') }}</p>
    <span class="more">{{ __('shop.path_'.$key.'_link') }} →</span>
  </a>
  @endforeach
</section>

@if ($featured->isNotEmpty())
<section class="wrap block">
  <div class="block-head"><h2>{{ __('shop.popular') }}</h2><a href="{{ lr('menu') }}" class="more">{{ __('shop.full_menu') }} →</a></div>
  <div class="grid4">
    @foreach ($featured as $product)@include('theme::partials.product-card')@endforeach
  </div>
</section>
@endif

@if ($packages->isNotEmpty())
<section class="wrap block">
  <div class="block-head"><h2>{{ __('extra.pkg_home') }}</h2><a href="{{ lr('packages') }}" class="more">{{ __('extra.pkg_all') }} →</a></div>
  <div class="grid3">@foreach ($packages as $package)@include('theme::partials.package-card')@endforeach</div>
</section>
@endif

<section class="wrap block">
  <h2>{{ __('shop.how_title') }}</h2>
  <div class="grid3 steps">
    @foreach ([1, 2, 3] as $i)
      <div class="step"><span class="num">{{ $i }}</span><h3>{{ __('shop.how_'.$i) }}</h3><p class="muted">{{ __('shop.how_'.$i.'_text') }}</p></div>
    @endforeach
  </div>
</section>

@if ($reviews->isNotEmpty())
<section class="wrap block">
  <div class="block-head"><h2>{{ __('extra.reviews_home') }}</h2><a href="{{ lr('reviews') }}" class="more">{{ __('extra.reviews_all') }} →</a></div>
  <div class="reviews-grid">@foreach ($reviews as $r)@include('theme::partials.review-card', ['r' => $r])@endforeach</div>
</section>
@endif

@if ($photos->isNotEmpty())
<section class="wrap block">
  <div class="block-head"><h2>{{ __('extra.gallery_home') }}</h2><a href="{{ lr('gallery') }}" class="more">{{ __('extra.gallery_all') }} →</a></div>
  <div class="photos home-photos">@foreach ($photos as $p)<a href="{{ lr('album', $p->album->slug) }}" class="photo"><img src="{{ asset('storage/'.$p->path) }}" alt="{{ $p->tr('alt') ?: $p->album->tr('title') }}" loading="lazy"></a>@endforeach</div>
</section>
@endif

<section class="wrap block">
  <div class="calc calc-teaser">
    <div><h2>{{ __('shop.calc_teaser') }}</h2><p class="muted">{{ __('shop.calc_teaser_text') }}</p></div>
    <a href="{{ lr('events') }}" class="btn btn-gold">{{ __('shop.calc_open') }}</a>
  </div>
</section>
@endsection
