@extends('theme::layout')
@section('title', $package->tr('name'))
@section('meta_title', __('seo.package_title', ['name' => $package->tr('name'), 'price' => $package->price()]))
@section('description', \Illuminate\Support\Str::limit(trim(($package->tr('short') ? rtrim($package->tr('short'), '.').'. ' : '').__('seo.package_desc', ['name' => $package->tr('name'), 'price' => $package->price(), 'n' => $package->min_persons])), 158))
@section('og_type', 'product')
@if ($package->imageUrl())@section('og_image', $package->imageUrl())@endif
@php($crumbs = [[__('shop.home'), lr('home')], [__('extra.pkg_title'), lr('packages')], [$package->tr('name'), lr('package', $package->slug)]])
@section('schema'){!! \App\Support\Seo::package($package) !!}{!! \App\Support\Seo::breadcrumbs($crumbs) !!}@endsection

@section('content')
@include('theme::partials.crumbs')
<section class="wrap pkg-head">
  <div class="pkg-photo">@if ($img = $package->imageUrl())<img src="{{ $img }}" alt="{{ $package->tr('name') }}">@else<span class="photo photo-empty" aria-hidden="true">@include('partials.logo', ['tag' => false])</span>@endif</div>
  <div class="pkg-intro">
    <a class="eyebrow" href="{{ lr('packages') }}">{{ __('extra.pkg_title') }}</a>
    <h1>{{ $package->tr('name') }}</h1>
    @if ($s = $package->tr('short'))<p class="lead">{{ $s }}</p>@endif
    <div class="pdp-price">{{ __('extra.per_person', ['sum' => $package->price()]) }}</div>
    @if ($d = $package->tr('description'))<p class="muted">{{ $d }}</p>@endif
    <ul class="pdp-notes">
      <li>@include('theme::partials.icon', ['name' => 'plate', 'size' => 16]){{ __('extra.pkg_persons_range', ['min' => $package->min_persons, 'max' => $package->max_persons]) }}</li>
      <li>@include('theme::partials.icon', ['name' => 'truck', 'size' => 16]){{ __('shop.order_ahead', ['hours' => $package->lead_hours]) }}</li>
      <li>@include('theme::partials.icon', ['name' => 'check', 'size' => 16]){{ __('extra.pkg_swap_note') }}</li>
    </ul>
  </div>
</section>

<form method="post" action="{{ lr('cart.set') }}" class="wrap two-col pkg-form" id="pkg" data-base="{{ $package->price_per_person_cents }}" data-money="{{ json_encode(\App\Support\Money::style()) }}">@csrf
  <input type="hidden" name="package" value="{{ $package->id }}">
  <div class="steps-form">
    <div class="card fstep">
      <h2><span class="num">1</span>{{ __('extra.pkg_step_persons') }}</h2>
      <div class="pkg-persons">
        <div class="qty"><button type="button" data-pstep="-5" aria-label="-5">−</button><input type="number" name="persons" id="persons" value="{{ $package->persons }}" min="{{ $package->min_persons }}" max="{{ $package->max_persons }}" inputmode="numeric" aria-label="{{ __('extra.pkg_step_persons') }}"><button type="button" data-pstep="5" aria-label="+5">+</button></div>
        <span class="muted small">{{ __('extra.pkg_persons_range', ['min' => $package->min_persons, 'max' => $package->max_persons]) }}</span>
      </div>
    </div>

    <div class="card fstep">
      <h2><span class="num">2</span>{{ __('extra.pkg_step_menu') }}</h2>
      <p class="muted small" style="margin:0">{{ __('extra.pkg_step_menu_t') }}</p>
      @foreach ($package->slots as $slot)
        @php($opts = $slot->options->filter(fn ($o) => $o->product?->is_active))
        @continue($opts->isEmpty())
        <fieldset class="pkg-slot">
          <legend><strong>{{ $slot->tr('name') }}</strong>@if ($n = $slot->tr('note'))<span class="muted small">{{ $n }}</span>@endif</legend>
          <div class="pkg-opts">
            @foreach ($opts as $o)
              <label class="pkg-opt">
                <input type="radio" name="choices[{{ $slot->id }}]" value="{{ $o->product_id }}" data-extra="{{ $o->extra_cents }}" data-name="{{ $o->product->tr('name') }}" @checked(($choices[$slot->id] ?? null) === $o->product_id)>
                <span class="pkg-opt-in">
                  @if ($img = $o->product->imageUrl())<img src="{{ $img }}" alt="" loading="lazy">@else<i class="pkg-opt-ph">@include('theme::partials.icon', ['name' => 'plate', 'size' => 18])</i>@endif
                  <span class="pkg-opt-txt"><b>{{ $o->product->tr('name') }}</b>
                    <small>@if ($o->extra_cents){{ __('extra.pkg_extra', ['sum' => money($o->extra_cents)]) }}@elseif ($o->is_default){{ __('extra.pkg_included') }}@else{{ __('extra.pkg_no_extra') }}@endif</small></span>
                  <span class="pkg-check">@include('theme::partials.icon', ['name' => 'check', 'size' => 14])</span>
                </span>
              </label>
            @endforeach
          </div>
        </fieldset>
      @endforeach
    </div>
  </div>

  <aside class="card summary pkg-sum">
    <h2 class="sub">{{ __('shop.summary') }}</h2>
    <div class="sum-line"><span>{{ __('extra.pkg_base') }}</span><span>{{ $package->price() }}</span></div>
    <div class="sum-line" id="pkg-extra-line" hidden><span>{{ __('extra.pkg_swaps') }}</span><span id="pkg-extra"></span></div>
    <div class="sum-line"><span>{{ __('extra.pkg_per_person') }}</span><span id="pkg-per"></span></div>
    <div class="sum-line"><span>{{ __('extra.pkg_step_persons') }}</span><span id="pkg-n"></span></div>
    <div class="sum-line grand"><span>{{ __('shop.total') }}</span><span id="pkg-total"></span></div>
    <button class="btn btn-gold btn-block">@include('theme::partials.icon', ['name' => 'cart', 'size' => 18]){{ __('shop.add_to_cart') }}</button>
    <p class="muted small" style="margin:0">{{ __('extra.pkg_delivery_note') }}</p>
  </aside>
  <div class="pkg-bar only-phone"><span><small class="muted">{{ __('shop.total') }}</small><b id="pkg-total-bar"></b></span><button class="btn btn-gold">{{ __('shop.add_to_cart') }}</button></div>
</form>

@if ($others->isNotEmpty())
<section class="wrap block"><h2>{{ __('extra.pkg_others') }}</h2><div class="grid3">@foreach ($others as $package)@include('theme::partials.package-card')@endforeach</div></section>
@endif
@push('scripts')
<script>pirTrack('ViewContent',{!! json_encode(['id' => 'menu-'.$package->id, 'name' => $package->tr('name'), 'value' => $package->price_per_person_cents * $package->persons / 100], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!});</script>
<script>
(function(){const f=document.getElementById('pkg');if(!f)return;const st=JSON.parse(f.dataset.money),base=+f.dataset.base,n=f.querySelector('#persons');
  const fmt=c=>{const sp=st.space?'\u00A0':'';let [i,d]=(c/100).toFixed(c%100?2:0).split('.');i=i.replace(/\B(?=(\d{3})+(?!\d))/g,st.group);const num=d?i+st.decimal+d:i;return st.before?st.symbol+sp+num:num+sp+st.symbol};
  const calc=()=>{let extra=0;f.querySelectorAll('.pkg-opt input:checked').forEach(r=>extra+=+r.dataset.extra);const p=Math.max(+n.min,Math.min(+n.max,+n.value||+n.min));const per=base+extra;
    f.querySelector('#pkg-extra-line').hidden=!extra;f.querySelector('#pkg-extra').textContent='+'+fmt(extra);f.querySelector('#pkg-per').textContent=fmt(per);f.querySelector('#pkg-n').textContent=p;
    f.querySelector('#pkg-total').textContent=fmt(per*p);f.querySelector('#pkg-total').dataset.c=per*p;f.querySelector('#pkg-total-bar').textContent=fmt(per*p)};
  f.querySelectorAll('[data-pstep]').forEach(b=>b.addEventListener('click',()=>{n.value=Math.max(+n.min,Math.min(+n.max,(+n.value||0)+(+b.dataset.pstep)));calc()}));
  n.addEventListener('input',calc);n.addEventListener('change',()=>{n.value=Math.max(+n.min,Math.min(+n.max,+n.value||+n.min));calc()});
  f.addEventListener('change',calc);calc();
  f.addEventListener('submit',()=>pirTrack('AddToCart',{id:'menu-'+f.package.value,name:@json($package->tr('name')),value:Math.round(parseFloat(f.querySelector('#pkg-total').dataset.c||0))/100}));
})();
</script>
@endpush
@endsection
