@extends('theme::layout')
@section('title', __('shop.account'))
@section('noindex', '1')
@section('content')
<section class="wrap page-head">
  <h1>{{ __('shop.account') }}</h1>
  <form method="post" action="{{ lr('logout') }}">@csrf<span class="muted">{{ $user->email }}</span> <button class="link-btn">{{ __('shop.logout') }}</button>
    @if ($user->isStaff()) <a href="{{ url(config('site.admin_path')) }}" class="btn btn-line btn-sm">Админ панел</a>@endif</form>
</section>
<section class="wrap acc-grid">
  @if ($errors->any())<div class="err-box wide">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

  <div class="card fstep wide">
    <h2><span class="num">1</span>{{ __('shop.my_orders') }}</h2>
    @forelse ($orders as $o)
      <div class="order-row">
        <div><strong>#{{ $o->number }}</strong> · {{ __('shop.order_status.'.$o->status) }}<small>{{ $o->delivery_date->format('d.m.Y') }}, {{ $o->delivery_slot }} · {{ $o->items->map(fn ($i) => $i->qty.' × '.$i->name)->take(3)->implode(', ') }}</small></div>
        <strong class="line-total">{{ money($o->total_cents) }}</strong>
        <form method="post" action="{{ lr('reorder', $o->number) }}">@csrf<button class="btn btn-gold btn-sm">{{ __('shop.reorder') }}</button></form>
      </div>
    @empty
      <p class="muted">{{ __('shop.no_orders') }}</p><a href="{{ lr('menu') }}" class="btn btn-gold" style="align-self:flex-start">{{ __('shop.continue_shopping') }}</a>
    @endforelse
  </div>

  <div class="card fstep" id="addresses">
    <h2><span class="num">2</span>{{ __('shop.my_addresses') }}</h2>
    @foreach ($addresses as $a)
      <div class="addr">
        <div><strong>{{ $a->label ?: $a->zone?->tr('name') }}</strong> @if ($a->is_default)<span class="chip chip-sm on">{{ __('shop.default') }}</span>@endif<br><span class="muted">{{ $a->address }}@if ($a->zone), {{ $a->zone->tr('name') }}@endif</span></div>
        <div>
          @unless ($a->is_default)<form method="post" action="{{ lr('address.default', $a->id) }}">@csrf<button class="link-btn">{{ __('shop.make_default') }}</button></form>@endunless
          <form method="post" action="{{ lr('address.delete', $a->id) }}">@csrf<button class="link-btn">{{ __('shop.remove') }}</button></form>
        </div>
      </div>
    @endforeach
    <form method="post" action="{{ lr('address.store') }}" class="steps-form" style="gap:12px">@csrf
      <div class="lbl">{{ __('shop.new_address') }}</div>
      <label class="fld"><span>{{ __('shop.address_label') }}</span><input name="label" class="input" placeholder="{{ __('shop.address_label_ph') }}"></label>
      <div class="lbl">{{ __('shop.zone') }}</div>
      <div class="tiles tiles-2">@foreach ($zones as $z)<label class="tile tile-sm"><input type="radio" name="delivery_zone_id" value="{{ $z->id }}" @checked($loop->first) required><span>{{ $z->tr('name') }}</span></label>@endforeach</div>
      <label class="fld"><span>{{ __('shop.address') }}</span><input name="address" class="input" required placeholder="{{ __('shop.address_ph') }}" autocomplete="street-address"></label>
      <button class="btn btn-gold">{{ __('shop.add_address') }}</button>
    </form>
  </div>

  <form method="post" action="{{ lr('account.update') }}" class="card fstep">@csrf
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
@endsection
