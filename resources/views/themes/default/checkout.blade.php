@extends('theme::layout')
@section('title', __('shop.checkout_title'))

@section('noindex', '1')
@section('content')
<section class="wrap page-head"><h1>{{ __('shop.checkout_title') }}</h1></section>
<form method="post" action="{{ lr('checkout.store') }}" class="wrap two-col" id="checkout">@csrf
  <div class="steps-form">
    @guest<p class="flash" style="margin:0">{{ __('shop.login_hint') }} <a href="{{ lr('login') }}">{{ __('shop.login') }}</a></p>@endguest
    @include('theme::partials.errs')

    <div class="card fstep">
      <h2><span class="num">1</span>{{ __('shop.step_delivery') }}</h2>
      <div class="tiles tiles-2">
        <label class="tile"><input type="radio" name="delivery_method" value="delivery" @checked(old('delivery_method', 'delivery') === 'delivery')><span>@include('theme::partials.icon', ['name' => 'truck']){{ __('shop.delivery') }}</span></label>
        @if (setting('shop.pickup', true))
        <label class="tile"><input type="radio" name="delivery_method" value="pickup" @checked(old('delivery_method') === 'pickup')><span>@include('theme::partials.icon', ['name' => 'plate']){{ __('shop.pickup') }}<small>{{ __('shop.pickup_text') }}</small></span></label>
        @endif
      </div>
      <div class="only-delivery">
        <div class="lbl">{{ __('shop.zone') }}</div>
        <div class="tiles tiles-3">
          @foreach ($zones as $z)
            <label class="tile tile-sm"><input type="radio" name="zone" value="{{ $z->id }}" @checked((int) old('zone', $addresses->firstWhere('is_default', true)?->delivery_zone_id ?? $zones->first()?->id) === $z->id)><span>{{ $z->tr('name') }}<small>{{ money($z->fee_cents) }}@if ($z->free_from_cents) · 0 € > {{ money($z->free_from_cents) }}@endif</small></span></label>
          @endforeach
        </div>
        @if ($addresses->isNotEmpty())
        <div class="lbl">{{ __('shop.my_addresses') }}</div>
        <div class="tiles tiles-2">
          @foreach ($addresses as $a)
            <label class="tile tile-sm"><input type="radio" name="saved" value="{{ $a->id }}" data-zone="{{ $a->delivery_zone_id }}" data-address="{{ $a->address }}" data-details="{{ $a->details }}" @checked($a->is_default && ! old('address'))><span>{{ $a->label ?: $a->address }}@if ($a->label)<small>{{ $a->address }}</small>@endif</span></label>
          @endforeach
        </div>
        @endif
        <label class="fld"><span>{{ __('shop.address') }}</span><input name="address" class="input" value="{{ old('address', $addresses->firstWhere('is_default', true)?->address) }}" placeholder="{{ __('shop.address_ph') }}" autocomplete="street-address" @if ($map) data-addr-check="addr-out" @endif></label>
        @if ($map)<p id="addr-out" class="dz-result" hidden aria-live="polite"></p>@endif
        <label class="fld"><span>{{ __('extra.addr_details') }}</span><input name="address_details" class="input" maxlength="255" value="{{ old('address_details', $addresses->firstWhere('is_default', true)?->details) }}" placeholder="{{ __('extra.addr_details_ph') }}"></label>
        @if ($map)
        <details class="dz-details"><summary>{{ __('extra.dz_see_map') }}</summary>@include('theme::partials.delivery-map')</details>
        @endif
      </div>
      <div class="lbl">{{ __('shop.date') }}</div>
      <div class="dates">
        @foreach ($dates as $i => $d)
          <label @class(['tile', 'tile-date', 'more' => $i >= 7])><input type="radio" name="date" value="{{ $d->format('Y-m-d') }}" @checked(old('date', $dates[0]->format('Y-m-d')) === $d->format('Y-m-d'))><span><small>{{ $d->translatedFormat('D') }}</small><b>{{ $d->format('d.m') }}</b></span></label>
        @endforeach
        <button type="button" class="link-btn" id="more-dates">{{ __('shop.more_dates') }}</button>
      </div>
      <div class="lbl">{{ __('shop.slot') }}</div>
      <div class="tiles tiles-3">
        @foreach ($slots as $s)
          <label class="tile tile-sm"><input type="radio" name="slot" value="{{ $s }}" @checked(old('slot', $slots[0] ?? '') === $s)><span>{{ $s }}</span></label>
        @endforeach
      </div>
    </div>

    <div class="card fstep">
      <h2><span class="num">2</span>{{ __('shop.step_details') }}</h2>
      <div class="row2">
        <label class="fld"><span>{{ __('shop.name') }}</span><input name="name" class="input" required value="{{ old('name', $user?->name) }}" autocomplete="name"></label>
        <label class="fld"><span>{{ __('shop.phone') }}</span><input name="phone" class="input" required type="tel" value="{{ old('phone', $user?->phone) }}" autocomplete="tel"></label>
      </div>
      <label class="fld"><span>{{ __('shop.email') }}</span><input name="email" class="input" required type="email" value="{{ old('email', $user?->email) }}" autocomplete="email"></label>
      <label class="check"><input type="checkbox" name="wants_invoice" value="1" id="inv" @checked(old('wants_invoice'))><span>{{ __('shop.want_invoice') }}</span></label>
      <div class="invoice" @if (! old('wants_invoice')) hidden @endif>
        <div class="row2">
          <label class="fld"><span>{{ __('shop.company') }}</span><input name="invoice[company]" class="input" value="{{ old('invoice.company', $user?->invoice['company'] ?? '') }}"></label>
          <label class="fld"><span>{{ __('shop.eik') }}</span><input name="invoice[eik]" class="input" value="{{ old('invoice.eik', $user?->invoice['eik'] ?? '') }}"></label>
          <label class="fld"><span>{{ __('shop.vat') }}</span><input name="invoice[vat]" class="input" value="{{ old('invoice.vat', $user?->invoice['vat'] ?? '') }}"></label>
          <label class="fld"><span>{{ __('shop.mol') }}</span><input name="invoice[mol]" class="input" value="{{ old('invoice.mol', $user?->invoice['mol'] ?? '') }}"></label>
        </div>
        <label class="fld"><span>{{ __('shop.company_address') }}</span><input name="invoice[address]" class="input" value="{{ old('invoice.address', $user?->invoice['address'] ?? '') }}"></label>
      </div>
      <label class="fld"><span>{{ __('shop.notes') }}</span><textarea name="notes" class="input" rows="3" placeholder="{{ __('shop.notes_ph') }}">{{ old('notes') }}</textarea></label>
    </div>

    <div class="card fstep">
      <h2><span class="num">3</span>{{ __('shop.step_payment') }}</h2>
      <div class="tiles tiles-3">
        @foreach ($methods as $m)
          <label class="tile"><input type="radio" name="payment" value="{{ $m }}" @checked(old('payment', $methods[0]) === $m)><span>{{ __('shop.pay_'.$m) }}<small>{{ __('shop.pay_'.$m.'_text') }}</small></span></label>
        @endforeach
      </div>
      @if ($depositFrom > 0)<p class="muted small">{{ __('shop.deposit_note', ['sum' => money($depositFrom), 'percent' => $depositPercent]) }}</p>@endif
      <label class="check"><input type="checkbox" name="newsletter" value="1" @checked(old('newsletter'))><span>{{ __('shop.subscribe_opt') }}</span></label>
      <label class="check"><input type="checkbox" name="terms" value="1" required><span>{{ __('shop.terms') }}</span></label>
      @guest @include('theme::partials.bot') @endguest
    </div>
  </div>

  <aside class="card summary">
    <h2 class="sub">{{ __('shop.summary') }}</h2>
    @foreach ($totals['lines'] as $line)
      <div class="sum-line"><span>@if ($line->type === 'set'){{ $line->name }} · {{ trans_choice('extra.persons', $line->qty, ['n' => $line->qty]) }}@else{{ $line->qty }} × {{ $line->name }}@endif</span><span>{{ money($line->total) }}</span></div>
    @endforeach
    @include('theme::partials.totals')
    <div class="form-btns"><a href="{{ lr('cart') }}" class="btn btn-line">{{ __('shop.cancel') }}</a><button class="btn btn-gold">{{ __('shop.place_order') }}</button></div>
  </aside>
</form>
@include('theme::partials.address-check')
@push('scripts')
<script>pirTrack('InitiateCheckout',{!! json_encode(['value' => $totals['subtotal'] / 100, 'qty' => $totals['lines']->count()], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!});</script>
<script>
(function(){const f=document.getElementById('checkout');
  const sync=()=>{const pick=f.querySelector('[name=delivery_method]:checked')?.value==='pickup';f.querySelector('.only-delivery').hidden=pick;f.querySelector('[name=address]').required=!pick};
  f.querySelectorAll('[name=delivery_method]').forEach(r=>r.addEventListener('change',sync));sync();
  f.querySelectorAll('[name=saved]').forEach(r=>r.addEventListener('change',()=>{const a=f.querySelector('[name=address]');a.value=r.dataset.address;a.dispatchEvent(new Event('change'));f.querySelector('[name=address_details]').value=r.dataset.details||'';const z=f.querySelector('[name=zone][value="'+r.dataset.zone+'"]');if(z)z.checked=true}));
  document.getElementById('inv').addEventListener('change',e=>f.querySelector('.invoice').hidden=!e.target.checked);
  document.getElementById('more-dates').addEventListener('click',e=>{f.querySelector('.dates').classList.add('all');e.target.remove()});
})();
</script>
@endpush
@endsection
