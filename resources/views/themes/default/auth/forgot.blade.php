@extends('theme::layout')
@section('title', __('shop.forgot'))
@section('noindex', '1')
@section('content')
<section class="wrap auth">
  <h1>{{ __('shop.new_password') }}</h1>
  <form method="post" action="{{ lr('password.email') }}" class="card fstep">@csrf
    <label class="fld"><span>{{ __('shop.email') }}</span><input name="email" type="email" class="input" required autofocus autocomplete="email" value="{{ old('email') }}">@error('email')<span class="err">{{ $message }}</span>@enderror</label>
    @include('theme::partials.bot')
    <div class="form-btns"><a href="{{ lr('login') }}" class="btn btn-line">{{ __('shop.cancel') }}</a><button class="btn btn-gold">{{ __('shop.reset_btn') }}</button></div>
  </form>
</section>
@endsection
