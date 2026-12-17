@extends('theme::layout')
@section('title', __('shop.events_title'))
@section('meta_title', __('seo.events_title'))
@section('description', __('seo.events_desc'))
@section('schema'){!! \App\Support\Seo::service(__('seo.service_events'), __('seo.events_desc'), lr('events')) !!}{!! \App\Support\Seo::breadcrumbs([[__('shop.home'), lr('home')], [__('shop.events_title'), lr('events')]]) !!}@endsection

@section('content')
<section class="wrap page-head"><h1>{{ __('shop.events_title') }}</h1><p class="muted">{{ __('shop.events_lead') }}</p></section>

@if (session('sent'))
  <section class="wrap narrow done"><span class="ico big">@include('theme::partials.icon', ['name' => 'glass'])</span><p class="lead">{{ __('shop.ev_sent') }}</p></section>
@else
<form method="post" action="{{ lr('events.store') }}" class="wrap two-col" id="evform">@csrf
  <div class="steps-form">
    @if ($errors->any())<div class="err-box">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    <div class="card fstep">
      <h2><span class="num">1</span>{{ __('shop.ev_step1') }}</h2>
      <div class="lbl">{{ __('shop.ev_type') }}</div>
      <div class="tiles tiles-3">
        @foreach (__('shop.event_types') as $k => $v)
          <label class="tile tile-sm"><input type="radio" name="event_type" value="{{ $k }}" @checked(old('event_type', 'wedding') === $k)><span>{{ $v }}</span></label>
        @endforeach
      </div>
      <div class="row2">
        <label class="fld"><span>{{ __('shop.ev_guests') }}</span><input type="number" name="guests" class="input" min="{{ $calc['min_guests'] }}" max="5000" value="{{ old('guests', 50) }}" required></label>
        <div class="fld"><span>{{ __('shop.ev_date') }}</span>@include('theme::partials.datepicker', ['name' => 'event_date', 'value' => old('event_date')])</div>
        <label class="fld"><span>{{ __('shop.ev_time') }}</span><input name="event_time" class="input" inputmode="numeric" pattern="[0-2][0-9]:[0-5][0-9]" placeholder="18:00" value="{{ old('event_time') }}"></label>
        <label class="fld"><span>{{ __('shop.ev_venue') }}</span><input name="venue" class="input" value="{{ old('venue') }}"></label>
      </div>
    </div>
    <div class="card fstep">
      <h2><span class="num">2</span>{{ __('shop.ev_step2') }}</h2>
      <div class="tiles tiles-3">
        @foreach (__('shop.styles') as $k => $v)
          <label class="tile"><input type="radio" name="service_style" value="{{ $k }}" @checked(old('service_style', 'finger') === $k)><span>{{ $v }}<small>{{ __('shop.styles_text.'.$k) }}</small><small class="gold">{{ __('shop.ev_per_guest', ['sum' => money($calc['styles'][$k])]) }}</small></span></label>
        @endforeach
      </div>
      <div class="lbl">{{ __('shop.ev_extras') }}</div>
      <div class="tiles tiles-4">
        @foreach (__('shop.extras') as $k => $v)
          <label class="tile tile-sm"><input type="checkbox" name="extras[]" value="{{ $k }}" @checked(in_array($k, old('extras', []), true))><span>{{ $v }}</span></label>
        @endforeach
      </div>
    </div>
    <div class="card fstep">
      <h2><span class="num">3</span>{{ __('shop.ev_step3') }}</h2>
      <div class="row2">
        <label class="fld"><span>{{ __('shop.name') }}</span><input name="name" class="input" required value="{{ old('name') }}" autocomplete="name"></label>
        <label class="fld"><span>{{ __('shop.ev_company') }}</span><input name="company" class="input" value="{{ old('company') }}"></label>
        <label class="fld"><span>{{ __('shop.phone') }}</span><input name="phone" type="tel" class="input" required value="{{ old('phone') }}" autocomplete="tel"></label>
        <label class="fld"><span>{{ __('shop.email') }}</span><input name="email" type="email" class="input" required value="{{ old('email') }}" autocomplete="email"></label>
      </div>
      <label class="fld"><span>{{ __('shop.ev_message') }}</span><textarea name="message" class="input" rows="4">{{ old('message') }}</textarea></label>
      @include('theme::partials.bot')
    </div>
  </div>
  <aside class="card summary sticky">
    <div class="lbl">{{ __('shop.ev_estimate') }}</div>
    <div class="estimate" id="est">-</div>
    <p class="muted small" id="est-pg"></p>
    <p class="muted small">{{ __('shop.ev_note') }}</p>
    <div class="form-btns"><a href="{{ lr('home') }}" class="btn btn-line">{{ __('shop.cancel') }}</a><button class="btn btn-gold">{{ __('shop.ev_send') }}</button></div>
  </aside>
</form>
@push('scripts')
<script>
(function(){const f=document.getElementById('evform'),c=@json($calc),loc=document.documentElement.lang,cur=@json(config('site.currency.code'));
  const style=@json(config('site.languages.'.app()->getLocale().'.money'));
  const fmt=v=>{const n=new Intl.NumberFormat(loc,{maximumFractionDigits:0}).format(v/100);return style.symbol==='before'?'€'+(style.space?' ':'')+n:n+(style.space?' ':'')+'€'};
  const calc=()=>{const g=Math.max(0,+f.guests.value||0),s=f.querySelector('[name=service_style]:checked')?.value,ex=[...f.querySelectorAll('[name="extras[]"]:checked')].map(x=>x.value);
    let t=(c.styles[s]||0)*g;if(ex.includes('drinks'))t+=c.extras.drinks.per_guest*g;if(ex.includes('staff'))t+=Math.ceil(g/c.extras.staff.per_guests)*c.extras.staff.price;
    if(ex.includes('equipment'))t+=c.extras.equipment.per_guest*g;if(ex.includes('decor'))t+=c.extras.decor.fixed;
    document.getElementById('est').textContent=g?fmt(t):'-';document.getElementById('est-pg').textContent=g?{!! json_encode(__('shop.ev_per_guest', ['sum' => '#']), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}.replace('#',fmt(t/g)):''};
  f.addEventListener('input',calc);f.addEventListener('change',calc);calc();
})();
</script>
@endpush
@endif
@endsection
