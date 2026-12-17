@extends('theme::layout')
@section('title', __('shop.new_password'))
@section('noindex', '1')
@section('content')
<section class="wrap auth">
  <h1>{{ __('shop.new_password') }}</h1>
  <form method="post" action="{{ lr('password.update') }}" class="card fstep">@csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label class="fld"><span>{{ __('shop.email') }}</span><input name="email" type="email" class="input" required autocomplete="email" value="{{ old('email', $email) }}">@error('email')<span class="err">{{ $message }}</span>@enderror</label>
    <label class="fld"><span>{{ __('shop.new_password') }}</span><input name="password" type="password" class="input" required autocomplete="new-password">@error('password')<span class="err">{{ $message }}</span>@enderror</label>
    <label class="fld"><span>{{ __('shop.password_confirm') }}</span><input name="password_confirmation" type="password" class="input" required autocomplete="new-password"></label>
    <button class="btn btn-gold">{{ __('shop.save') }}</button>
  </form>
</section>
@endsection
