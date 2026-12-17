@extends('theme::layout')
@section('title', __('shop.login'))
@section('noindex', '1')
@section('content')
<section class="wrap auth">
  <h1>{{ __('shop.login') }}</h1>
  <form method="post" action="{{ lr('login.store') }}" class="card fstep">@csrf
    <label class="fld"><span>{{ __('shop.email') }}</span><input name="email" type="email" class="input" required autofocus autocomplete="email" value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="e-email" @enderror>@error('email')<span class="err" id="e-email">{{ $message }}</span>@enderror</label>
    <label class="fld"><span>{{ __('shop.password') }}</span><input name="password" type="password" class="input" required autocomplete="current-password"></label>
    @include('theme::partials.bot')
    <button class="btn btn-gold">{{ __('shop.login') }}</button>
    <div class="auth-links"><a href="{{ lr('password.forgot') }}">{{ __('shop.forgot') }}</a><span>{{ __('shop.no_account') }} <a href="{{ lr('register') }}">{{ __('shop.register') }}</a></span></div>
  </form>
</section>
@endsection
