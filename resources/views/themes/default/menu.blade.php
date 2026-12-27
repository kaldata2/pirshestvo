@extends('theme::layout')
@section('title', $category ? $category->tr('name') : __('shop.menu_title'))
@section('meta_title', $category ? __('seo.category_title', ['name' => $category->tr('name')]) : __('seo.menu_title'))
@section('description', $category ? ($category->tr('description') ?: __('seo.category_desc', ['name' => $category->tr('name')])) : __('seo.menu_desc'))

@section('content')
{{-- Филтрите и подредбата са формуляри с бутони, не връзки: Google не обхожда хилядите им комбинации (Search Console, 27.12.2026). --}}
@php
$hidden = function (array $change) use ($diets, $sort) {
    $state = array_merge(['diet' => $diets, 'sort' => $sort], $change);
    $html = '';
    foreach ((array) $state['diet'] as $d) {
        $html .= '<input type="hidden" name="diet[]" value="'.e($d).'">';
    }

    return $html.($state['sort'] ? '<input type="hidden" name="sort" value="'.e($state['sort']).'">' : '');
};
@endphp
@php($crumbs = array_filter([[__('shop.home'), lr('home')], [__('shop.menu_title'), lr('menu')], $category ? [$category->tr('name'), lr('category', $category->slug)] : null]))
@section('schema'){!! \App\Support\Seo::breadcrumbs($crumbs) !!}{!! \App\Support\Seo::itemList($products) !!}@endsection
@include('theme::partials.crumbs')
<section class="wrap page-head">
  <h1>{{ $category ? $category->tr('name') : __('shop.menu_title') }}</h1>
  <p class="muted">{{ $category?->tr('description') ?: __('shop.menu_lead') }}</p>
</section>

<section class="wrap shop">
  <div class="cats">
    <a href="{{ lr('menu') }}" data-keep-filters @class(['chip', 'on' => ! $category])>{{ __('shop.all') }}</a>
    @foreach ($categories as $c)
      <a href="{{ lr('category', $c->slug) }}" data-keep-filters @class(['chip', 'on' => $category?->id === $c->id])>{{ $c->tr('name') }}</a>
    @endforeach
  </div>

  <div class="toolbar">
    <button type="button" class="btn btn-line btn-sm only-phone" data-open="filters">@include('theme::partials.icon', ['name' => 'leaf', 'size' => 16]){{ __('shop.filters') }}@if (count($diets)) ({{ count($diets) }})@endif</button>
    <div class="diet-chips only-desktop">
      @foreach (config('site.diets') as $d)
        @php($on = in_array($d, $diets, true))
        <form method="get" class="chip-f">{!! $hidden(['diet' => $on ? array_values(array_diff($diets, [$d])) : [...$diets, $d]]) !!}<button @class(['chip', 'chip-sm', 'chip-diet', 'on' => $on]) aria-pressed="{{ $on ? 'true' : 'false' }}">@include('theme::partials.icon', ['name' => $on ? 'check' : 'leaf', 'size' => 14]){{ __('shop.diets.'.$d) }}</button></form>
      @endforeach
    </div>
    <div class="dd dd-right">
      <button type="button" class="btn btn-line btn-sm" data-dd>{{ __('shop.sort') }}: {{ __('shop.sort_'.($sort ?? 'default')) }}</button>
      <div class="dd-menu">
        @foreach (['default' => null, 'price_asc' => 'price_asc', 'price_desc' => 'price_desc', 'new' => 'new'] as $label => $val)
          <form method="get">{!! $hidden(['sort' => $val]) !!}<button @class(['on' => $sort === $val])>{{ __('shop.sort_'.$label) }}</button></form>
        @endforeach
      </div>
    </div>
  </div>

  @if ($packages->isNotEmpty())
    <div class="block-head menu-pkgs-head"><h2 class="sub">{{ __('extra.pkg_title') }}</h2><a href="{{ lr('packages') }}" class="more">{{ __('extra.pkg_all') }} →</a></div>
    <div class="grid3">@foreach ($packages as $package)@include('theme::partials.package-card')@endforeach</div>
    <h2 class="sub">{{ __('extra.pkg_single') }}</h2>
  @endif
  @if ($products->isEmpty())
    <p class="empty">{{ __('shop.no_products') }}</p>
  @else
    <div class="grid4">@foreach ($products as $product)@include('theme::partials.product-card')@endforeach</div>
  @endif
</section>

{{-- Филтри на телефон: цял екран, всеки избор важи веднага, екранът остава отворен. --}}
<div class="sheet" id="filters" hidden>
  <div class="sheet-in">
    <div class="drawer-top"><strong>{{ __('shop.filters') }}</strong><button type="button" class="icon-btn" data-close="filters" aria-label="{{ __('shop.close') }}">×</button></div>
    <div class="sheet-list sheet-chips">
      @foreach (config('site.diets') as $d)
        <label class="fchip"><input type="checkbox" value="{{ $d }}" data-diet @checked(in_array($d, $diets, true))>@include('theme::partials.icon', ['name' => 'leaf', 'size' => 16])<span>{{ __('shop.diets.'.$d) }}</span></label>
      @endforeach
    </div>
    <div class="sheet-foot"><form method="get" class="chip-f">{!! $hidden(['diet' => []]) !!}<button class="btn btn-line">{{ __('shop.clear_filters') }}</button></form><button type="button" class="btn btn-gold" data-close="filters" id="filters-count">{{ __('shop.show_results', ['count' => $products->count()]) }}</button></div>
  </div>
</div>
@push('scripts')
<script>
// смяна на категория пази избраните филтри и подредбата (в самата връзка ги няма - заради Google)
document.addEventListener('click',e=>{const a=e.target.closest&&e.target.closest('a[data-keep-filters]');if(a&&location.search&&!a.search){const p=new URLSearchParams(location.search);p.delete('page');const q=p.toString();if(q)a.href=a.pathname+'?'+q}});
document.querySelectorAll('[data-diet]').forEach(c=>c.addEventListener('change',async()=>{
  const u=new URL(location.href);u.searchParams.delete('diet[]');u.searchParams.delete('diet[0]');
  [...u.searchParams.keys()].filter(k=>k.startsWith('diet')).forEach(k=>u.searchParams.delete(k));
  document.querySelectorAll('[data-diet]:checked').forEach(x=>u.searchParams.append('diet[]',x.value));
  const html=await (await fetch(u)).text();const doc=new DOMParser().parseFromString(html,'text/html');
  const g=document.querySelector('.shop'),n=doc.querySelector('.shop');if(g&&n){g.innerHTML=n.innerHTML}
  const fc=doc.getElementById('filters-count');if(fc)document.getElementById('filters-count').textContent=fc.textContent;
  history.replaceState(null,'',u);
  document.querySelectorAll('.shop [data-open]').forEach(b=>b.addEventListener('click',()=>{document.getElementById(b.dataset.open).hidden=false}));
}));
</script>
@endpush
@endsection
