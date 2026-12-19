@extends('theme::layout')
@section('title', $product->tr('name'))
@section('meta_title', __('seo.product_title', ['name' => $product->tr('name'), 'price' => money($product->price_cents)]))
@section('og_type', 'product')
@section('meta_extra')<meta property="product:price:amount" content="{{ number_format($product->price_cents / 100, 2, '.', '') }}">
<meta property="product:price:currency" content="{{ config('site.currency.code') }}">@endsection
@php($seoDesc = trim(strip_tags($product->tr('description') ?: (string) $product->tr('short'))))
@section('description', mb_strlen($seoDesc) >= 70 ? $seoDesc : trim($seoDesc.' '.__('seo.product_desc', ['name' => $product->tr('name'), 'price' => money($product->price_cents)])))

@section('og_type', 'product')
@if ($product->imageUrl())@section('og_image', $product->imageUrl())@endif
@php($crumbs = array_filter([[__('shop.home'), lr('home')], [__('shop.menu_title'), lr('menu')], $product->category ? [$product->category->tr('name'), lr('category', $product->category->slug)] : null, [$product->tr('name'), lr('product', $product->slug)]]))
@section('schema'){!! \App\Support\Seo::product($product) !!}{!! \App\Support\Seo::breadcrumbs($crumbs) !!}@endsection

@section('content')
@include('theme::partials.crumbs')
<section class="wrap pdp">
  <div class="pdp-gallery">
    @forelse ($product->images as $i => $img)
      <img src="{{ asset('storage/'.$img->path) }}" alt="{{ $product->tr('name') }}" @class(['main' => $i === 0]) @if ($i) loading="lazy" @endif>
    @empty
      <span class="photo photo-empty" aria-hidden="true">@include('partials.logo', ['tag' => false])</span>
    @endforelse
  </div>
  <div class="pdp-info">
    @if ($product->category)<a class="eyebrow" href="{{ lr('category', $product->category->slug) }}">{{ $product->category->tr('name') }}</a>@endif
    <h1>{{ $product->tr('name') }}</h1>
    <div class="meta">
      @if ($product->servesText())<span>{{ $product->servesText() }}</span>@endif
      @if ($product->pieces)<span>{{ __('shop.pieces', ['count' => $product->pieces]) }}</span>@endif
      @if ($product->weight_g)<span>{{ __('shop.weight', ['grams' => $product->weight_g]) }}</span>@endif
      @foreach ((array) $product->diets as $d)<span class="diet">{{ __('shop.diets.'.$d) }}</span>@endforeach
    </div>
    <div class="pdp-price">{{ $product->price() }} @if ($old = $product->oldPrice())<s>{{ $old }}</s><span class="tag tag-sale">{{ __('shop.sale') }}</span>@endif</div>
    @if ($d = $product->tr('description'))<p class="lead">{{ $d }}</p>@endif
    <form method="post" action="{{ lr('cart.add') }}" class="pdp-buy" data-add data-track='{{ json_encode(['id' => $product->id, 'name' => $product->tr('name'), 'value' => $product->price_cents / 100]) }}'>@csrf
      <input type="hidden" name="product" value="{{ $product->id }}">
      <div class="qty"><button type="button" data-step="-1" aria-label="{{ __('extra.qty_minus') }}">−</button><input type="number" name="qty" value="{{ $product->min_qty }}" min="{{ $product->min_qty }}" max="999" aria-label="{{ __('shop.qty') }}"><button type="button" data-step="1" aria-label="{{ __('extra.qty_plus') }}">+</button></div>
      <button class="btn btn-gold">@include('theme::partials.icon', ['name' => 'cart', 'size' => 18]){{ __('shop.add_to_cart') }}</button>
    </form>
    <ul class="pdp-notes">
      <li>@include('theme::partials.icon', ['name' => 'truck', 'size' => 16]){{ __('shop.order_ahead', ['hours' => $product->lead_hours]) }}</li>
      @if ($product->min_qty > 1)<li>@include('theme::partials.icon', ['name' => 'plate', 'size' => 16]){{ __('shop.min_qty', ['qty' => $product->min_qty]) }}</li>@endif
    </ul>
    @if ($ing = $product->tr('ingredients'))<div class="pdp-sec"><h3>{{ __('shop.ingredients') }}</h3><p class="muted">{{ $ing }}</p></div>@endif
    <div class="pdp-sec"><h3>{{ __('shop.allergens') }}</h3>
      <p class="muted">{{ $product->allergens ? collect($product->allergens)->map(fn ($a) => __('shop.allergen_names.'.$a))->implode(', ') : __('shop.no_allergens') }}</p></div>
    @include('theme::partials.share', ['title' => $product->tr('name'), 'url' => lr('product', $product->slug)])
  </div>
</section>
@if ($related->isNotEmpty())
<section class="wrap block"><h2>{{ __('shop.related') }}</h2><div class="grid4">@foreach ($related as $product)@include('theme::partials.product-card')@endforeach</div></section>
@endif
@push('scripts')
<script>pirTrack('ViewContent',{!! json_encode(['id' => $product->id, 'name' => $product->tr('name'), 'value' => $product->price_cents / 100], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!});</script>
<script>document.querySelectorAll('[data-step]').forEach(b=>b.addEventListener('click',()=>{const i=b.parentNode.querySelector('input');i.value=Math.max(+i.min,(+i.value||0)+(+b.dataset.step))}))</script>
@endpush
@endsection
