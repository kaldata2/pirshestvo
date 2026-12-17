@extends('theme::layout')
@section('title', __('extra.voucher_title'))
@section('meta_title', __('seo.voucher_title'))
@section('description', __('seo.voucher_desc'))
@php($crumbs = [[__('shop.home'), lr('home')], [__('extra.voucher_title'), lr('voucher')]])
@section('schema'){!! \App\Support\Seo::breadcrumbs($crumbs) !!}@endsection
@php($card = \App\Http\Controllers\CheckoutController::cardEnabled())

@section('content')
@include('theme::partials.crumbs')
<section class="wrap page-head">
  <h1>{{ __('extra.voucher_title') }}</h1>
  <p class="muted">{{ __('extra.voucher_lead') }}</p>
</section>
<section class="wrap auth" style="padding-top:0">
  @if (! $card)
    <div class="card"><p>{{ __('extra.voucher_card_off') }}</p><a href="{{ lr('contacts') }}" class="btn btn-gold">{{ __('shop.nav_contacts') }}</a></div>
  @else
  <form method="post" action="{{ lr('voucher.store') }}" class="card fstep" data-voucher novalidate>@csrf
    <fieldset class="amounts">
      <legend>{{ __('extra.voucher_amount') }}</legend>
      @php($sel = old('amount', 100))
      <div class="tiles">
        @foreach ($amounts as $a)
          <label class="tile"><input type="radio" name="amount_pick" value="{{ $a / 100 }}" @checked(abs((float) $sel - $a / 100) < 0.001)><span>{{ money($a) }}</span></label>
        @endforeach
        <label class="tile"><input type="radio" name="amount_pick" value="other" @checked(! in_array((float) $sel * 100, $amounts))><span>{{ __('extra.voucher_other') }}</span></label>
      </div>
      <label class="fld voucher-other" @if (in_array((float) $sel * 100, $amounts)) hidden @endif><span>{{ __('extra.amount_range', ['min' => money(2000), 'max' => money(100000)]) }}</span><input name="amount" type="number" min="20" max="1000" step="1" class="input" value="{{ $sel }}" inputmode="numeric" @error('amount') aria-invalid="true" @enderror></label>
      @include('theme::partials.err', ['f' => 'amount'])
    </fieldset>
    <div class="row2">
      <label class="fld"><span>{{ __('extra.voucher_buyer') }}</span><input name="buyer_name" class="input" required value="{{ old('buyer_name', auth()->user()?->name) }}" autocomplete="name" @error('buyer_name') aria-invalid="true" @enderror>@include('theme::partials.err', ['f' => 'buyer_name'])</label>
      <label class="fld"><span>{{ __('extra.voucher_buyer_email') }}</span><input name="buyer_email" type="email" class="input" required value="{{ old('buyer_email', auth()->user()?->email) }}" autocomplete="email" @error('buyer_email') aria-invalid="true" @enderror>@include('theme::partials.err', ['f' => 'buyer_email'])</label>
    </div>
    <div class="row2">
      <label class="fld"><span>{{ __('extra.voucher_recipient') }}</span><input name="recipient_name" class="input" value="{{ old('recipient_name') }}"></label>
      <label class="fld"><span>{{ __('extra.voucher_recipient_email') }}</span><input name="recipient_email" type="email" class="input" value="{{ old('recipient_email') }}" @error('recipient_email') aria-invalid="true" @enderror>@include('theme::partials.err', ['f' => 'recipient_email'])</label>
    </div>
    <p class="muted small">{{ __('extra.voucher_recipient_hint') }}</p>
    <label class="fld"><span>{{ __('extra.voucher_message') }}</span><textarea name="message" class="input" rows="3" maxlength="500">{{ old('message') }}</textarea></label>
    <label class="check"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))><span>{{ __('shop.terms') }}</span></label>
    @include('theme::partials.err', ['f' => 'terms'])
    @include('theme::partials.bot')
    <button class="btn btn-gold btn-lg" data-voucher-pay>{{ __('extra.voucher_pay', ['sum' => money((int) round((float) $sel * 100))]) }}</button>
  </form>
  @endif
</section>
@push('scripts')
<script>
(function(){const f=document.querySelector('[data-voucher]');if(!f)return;const amt=f.querySelector('[name=amount]'),other=f.querySelector('.voucher-other'),btn=f.querySelector('[data-voucher-pay]');
const fmt=new Intl.NumberFormat(document.documentElement.lang,{style:'currency',currency:'EUR',maximumFractionDigits:0});const label=@json(__('extra.voucher_pay', ['sum' => '__S__']));
function upd(){const p=f.querySelector('[name=amount_pick]:checked');if(p&&p.value!=='other'){amt.value=p.value;other.hidden=true}else{other.hidden=false}btn.textContent=label.replace('__S__',fmt.format(Number(amt.value)||0))}
f.querySelectorAll('[name=amount_pick]').forEach(r=>r.addEventListener('change',()=>{upd();if(r.value==='other'&&r.checked)amt.focus()}));amt.addEventListener('input',upd);upd();})();
</script>
@endpush
@endsection
