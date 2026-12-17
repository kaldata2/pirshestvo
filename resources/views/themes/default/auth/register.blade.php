@extends('theme::layout')
@section('title', __('shop.register'))
@section('noindex', '1')
@section('content')
<section class="wrap auth">
  <h1>{{ __('shop.register') }}</h1>
  <p class="muted">{{ __('shop.register_lead') }}</p>
  <form method="post" action="{{ lr('register.store') }}" class="card fstep">@csrf
    @foreach ([['name', 'text', 'name', 'name'], ['email', 'email', 'email', 'email'], ['phone', 'tel', 'phone', 'tel'], ['password', 'password', 'password', 'new-password']] as [$f, $type, $label, $ac])
      <label class="fld"><span>{{ __('shop.'.$label) }}</span><input name="{{ $f }}" type="{{ $type }}" class="input" required autocomplete="{{ $ac }}" @if ($f !== 'password') value="{{ old($f) }}" @endif @error($f) aria-invalid="true" aria-describedby="e-{{ $f }}" @enderror>@error($f)<span class="err" id="e-{{ $f }}">{{ $message }}</span>@enderror</label>
    @endforeach
    <label class="fld"><span>{{ __('shop.password_confirm') }}</span><input name="password_confirmation" type="password" class="input" required autocomplete="new-password"></label>
    <label class="check"><input type="checkbox" name="terms" value="1" required><span>{{ __('shop.terms') }}. {{ __('shop.consent') }}.</span></label>
    <label class="check"><input type="checkbox" name="newsletter" value="1" @checked(old('newsletter'))><span>{{ __('shop.subscribe_opt') }}</span></label>
    @include('theme::partials.bot')
    <div class="form-btns"><a href="{{ lr('home') }}" class="btn btn-line">{{ __('shop.cancel') }}</a><button class="btn btn-gold">{{ __('shop.register') }}</button></div>
    <div class="auth-links"><span>{{ __('shop.have_account') }} <a href="{{ lr('login') }}">{{ __('shop.login') }}</a></span></div>
  </form>
</section>
@endsection
