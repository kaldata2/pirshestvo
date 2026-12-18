@extends('theme::layout')
@section('title', __('shop.account'))
@section('noindex', '1')
@section('content')
<section class="wrap page-head acc-head">
  <div>
    <h1>{{ __('extra.acc_hello', ['name' => \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name]) }}</h1>
    <p class="muted">{{ $user->email }}@if ($orders->isNotEmpty()) · {{ trans_choice('extra.acc_orders_count', $orders->count(), ['n' => $orders->count()]) }}@endif</p>
  </div>
  <form method="post" action="{{ lr('logout') }}" class="acc-head-btns">@csrf
    @if ($user->isStaff())<a href="{{ url(config('site.admin_path')) }}" class="btn btn-line btn-sm">Админ панел</a>@endif
    <button class="btn btn-line btn-sm">{{ __('shop.logout') }}</button>
  </form>
</section>

{{-- Бързи връзки: плочки с иконка (на телефон три в ред). --}}
<nav class="wrap acc-tiles" aria-label="{{ __('shop.account') }}">
  <a href="#orders" class="acc-tile">@include('theme::partials.icon', ['name' => 'doc', 'size' => 22])<span>{{ __('extra.acc_tab_orders') }}</span>@if ($orders->isNotEmpty())<b>{{ $orders->count() }}</b>@endif</a>
  <a href="#addresses" class="acc-tile">@include('theme::partials.icon', ['name' => 'truck', 'size' => 22])<span>{{ __('extra.acc_tab_addresses') }}</span>@if ($addresses->isNotEmpty())<b>{{ $addresses->count() }}</b>@endif</a>
  <a href="#profile" class="acc-tile">@include('theme::partials.icon', ['name' => 'user', 'size' => 22])<span>{{ __('extra.acc_tab_profile') }}</span></a>
</nav>

<section class="wrap acc-grid">
  @include('theme::partials.errs', ['class' => 'wide'])

  <div class="card fstep wide" id="orders">
    <h2><span class="num">1</span>{{ __('shop.my_orders') }}</h2>
    @forelse ($orders as $o)
      <div class="order-row">
        <a href="{{ lr('account.order', $o->number) }}" class="order-row-main">
          <strong>#{{ $o->number }}</strong> <span @class(['ostat', 'ostat-'.$o->status])>{{ __('shop.order_status.'.$o->status) }}</span>
          <small>{{ $o->delivery_date->format('d.m.Y') }}, {{ $o->delivery_slot }} · {{ $o->items->map(fn ($i) => $i->label())->take(3)->implode(', ') }}@if ($o->items->count() > 3) …@endif</small>
        </a>
        <strong class="line-total">{{ money($o->total_cents) }}</strong>
        <div class="order-row-btns">
          <a href="{{ lr('account.order', $o->number) }}" class="btn btn-line btn-sm">{{ __('extra.acc_details') }}</a>
          <form method="post" action="{{ lr('reorder', $o->number) }}">@csrf<button class="btn btn-gold btn-sm">@include('theme::partials.icon', ['name' => 'cart', 'size' => 16]){{ __('shop.reorder') }}</button></form>
        </div>
      </div>
    @empty
      <p class="muted">{{ __('shop.no_orders') }}</p>
      <div class="btns"><a href="{{ lr('menu') }}" class="btn btn-gold">{{ __('shop.continue_shopping') }}</a><a href="{{ lr('packages') }}" class="btn btn-line">{{ __('extra.pkg_title') }}</a></div>
    @endforelse
  </div>

  @if ($favorites->isNotEmpty())
  <div class="wide acc-fav">
    <h2 class="sub">{{ __('extra.acc_favorites') }}</h2>
    <div class="grid4 grid-small">@foreach ($favorites as $product)@include('theme::partials.product-card')@endforeach</div>
  </div>
  @endif

  <div class="card fstep" id="addresses">
    <h2><span class="num">2</span>{{ __('shop.my_addresses') }}</h2>
    @foreach ($addresses as $a)
      <details class="addr">
        <summary>
          <span><strong>{{ $a->label ?: $a->zone?->tr('name') }}</strong> @if ($a->is_default)<span class="chip chip-sm on">{{ __('shop.default') }}</span>@endif<br>
            <span class="muted">{{ $a->address }}@if ($a->details), {{ $a->details }}@endif @if ($a->zone)· {{ $a->zone->tr('name') }}@endif</span></span>
          <span class="link-btn">{{ __('extra.acc_edit') }}</span>
        </summary>
        <form method="post" action="{{ lr('address.update', $a->id) }}" class="steps-form addr-form">@csrf
          <label class="fld"><span>{{ __('shop.address_label') }}</span><input name="label" class="input" value="{{ $a->label }}" placeholder="{{ __('shop.address_label_ph') }}"></label>
          <label class="fld"><span>{{ __('shop.address') }}</span><input name="address" class="input" required value="{{ $a->address }}" autocomplete="street-address" @if ($map) data-addr-check="addr-out-{{ $a->id }}" data-zone-field="delivery_zone_id" @endif></label>
          @if ($map)<p id="addr-out-{{ $a->id }}" class="dz-result" hidden aria-live="polite"></p>@endif
          <label class="fld"><span>{{ __('extra.addr_details') }}</span><input name="details" class="input" value="{{ $a->details }}" placeholder="{{ __('extra.addr_details_ph') }}"></label>
          <div class="lbl">{{ __('shop.zone') }}</div>
          <div class="tiles tiles-2">@foreach ($zones as $z)<label class="tile tile-sm"><input type="radio" name="delivery_zone_id" value="{{ $z->id }}" @checked($a->delivery_zone_id === $z->id) required><span>{{ $z->tr('name') }}</span></label>@endforeach</div>
          <div class="form-btns">
            <button class="btn btn-gold">{{ __('shop.save') }}</button>
          </div>
        </form>
        <div class="addr-actions">
          @unless ($a->is_default)<form method="post" action="{{ lr('address.default', $a->id) }}">@csrf<button class="link-btn">{{ __('shop.make_default') }}</button></form>@endunless
          <form method="post" action="{{ lr('address.delete', $a->id) }}">@csrf<button class="link-btn">{{ __('shop.remove') }}</button></form>
        </div>
      </details>
    @endforeach
    <details class="addr addr-new" @if ($addresses->isEmpty()) open @endif>
      <summary><strong>+ {{ __('shop.new_address') }}</strong></summary>
      <form method="post" action="{{ lr('address.store') }}" class="steps-form addr-form">@csrf
        <label class="fld"><span>{{ __('shop.address_label') }}</span><input name="label" class="input" placeholder="{{ __('shop.address_label_ph') }}"></label>
        <label class="fld"><span>{{ __('shop.address') }}</span><input name="address" class="input" required placeholder="{{ __('shop.address_ph') }}" autocomplete="street-address" @if ($map) data-addr-check="addr-out-new" data-zone-field="delivery_zone_id" @endif></label>
        @if ($map)<p id="addr-out-new" class="dz-result" hidden aria-live="polite"></p>@endif
        <label class="fld"><span>{{ __('extra.addr_details') }}</span><input name="details" class="input" placeholder="{{ __('extra.addr_details_ph') }}"></label>
        <div class="lbl">{{ __('shop.zone') }}</div>
        <div class="tiles tiles-2">@foreach ($zones as $z)<label class="tile tile-sm"><input type="radio" name="delivery_zone_id" value="{{ $z->id }}" @checked($loop->first) required><span>{{ $z->tr('name') }}</span></label>@endforeach</div>
        <div class="form-btns"><button class="btn btn-gold">{{ __('shop.add_address') }}</button></div>
      </form>
    </details>
    @if ($map)<a href="{{ lr('delivery') }}" class="link-btn">{{ __('extra.dz_see_map') }} →</a>@endif
  </div>

  <form method="post" action="{{ lr('account.update') }}" class="card fstep" id="profile">@csrf
    <h2><span class="num">3</span>{{ __('shop.profile') }}</h2>
    <label class="fld"><span>{{ __('shop.name') }}</span><input name="name" class="input" required value="{{ old('name', $user->name) }}" autocomplete="name"></label>
    <label class="fld"><span>{{ __('shop.phone') }}</span><input name="phone" type="tel" class="input" required value="{{ old('phone', $user->phone) }}" autocomplete="tel"></label>
    <div class="lbl">{{ __('shop.invoice_data') }}</div>
    <div class="row2">
      @foreach (['company' => 'company', 'eik' => 'eik', 'vat' => 'vat', 'mol' => 'mol'] as $f => $label)
        <label class="fld"><span>{{ __('shop.'.$label) }}</span><input name="invoice[{{ $f }}]" class="input" value="{{ old('invoice.'.$f, $user->invoice[$f] ?? '') }}"></label>
      @endforeach
    </div>
    <label class="fld"><span>{{ __('shop.company_address') }}</span><input name="invoice[address]" class="input" value="{{ old('invoice.address', $user->invoice['address'] ?? '') }}"></label>
    <div class="lbl">{{ __('shop.change_password') }}</div>
    <label class="fld"><span>{{ __('extra.current_password') }}</span><input name="current_password" type="password" class="input" autocomplete="current-password"></label>
    <div class="row2">
      <label class="fld"><span>{{ __('shop.new_password') }}</span><input name="password" type="password" class="input" autocomplete="new-password"></label>
      <label class="fld"><span>{{ __('shop.password_confirm') }}</span><input name="password_confirmation" type="password" class="input" autocomplete="new-password"></label>
    </div>
    <label class="check"><input type="checkbox" name="newsletter" value="1" @checked(old('newsletter', $user->newsletter))><span>{{ __('shop.subscribe_opt') }}</span></label>
    <button class="btn btn-gold">{{ __('shop.save') }}</button>
  </form>

  @unless ($user->isStaff())
  <form method="post" action="{{ lr('account.delete') }}" class="card fstep wide">@csrf
    <h2>{{ __('shop.delete_account') }}</h2>
    <p class="muted">{{ __('shop.delete_account_text') }}</p>
    <div class="coupon"><input name="password" type="password" class="input" required placeholder="{{ __('shop.password') }}" autocomplete="current-password" aria-label="{{ __('shop.password') }}"><button class="btn btn-line btn-sm">{{ __('shop.delete_account') }}</button></div>
  </form>
  @endunless
</section>
@include('theme::partials.address-check')
@endsection
