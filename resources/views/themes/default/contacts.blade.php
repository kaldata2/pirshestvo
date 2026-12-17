@extends('theme::layout')
@section('title', __('shop.contacts_title'))
@section('meta_title', __('seo.contacts_title'))
@section('description', __('seo.contacts_desc'))
@section('schema'){!! \App\Support\Seo::contactPage() !!}{!! \App\Support\Seo::breadcrumbs([[__('shop.home'), lr('home')], [__('shop.contacts_title'), lr('contacts')]]) !!}@endsection

@section('content')
<section class="wrap page-head"><h1>{{ __('shop.contacts_title') }}</h1></section>
<section class="wrap grid3 paths">
  <div class="card path"><span class="ico">@include('theme::partials.icon', ['name' => 'glass'])</span><h3>{{ __('shop.phone') }}</h3><p>@if ($p = setting('contact.phone'))<a href="tel:{{ preg_replace('/\s+/', '', $p) }}">{{ $p }}</a>@else - @endif</p></div>
  <div class="card path"><span class="ico">@include('theme::partials.icon', ['name' => 'doc'])</span><h3>{{ __('shop.write_us') }}</h3><p>@if ($m = setting('contact.email'))<a href="mailto:{{ $m }}">{{ $m }}</a>@else - @endif</p></div>
  <div class="card path"><span class="ico">@include('theme::partials.icon', ['name' => 'truck'])</span><h3>{{ __('shop.hours') }}</h3><p>{{ setting('contact.hours', '-') }}</p><p class="muted">{{ setting('contact.address') }}</p></div>
</section>
<section class="wrap auth" style="padding-top:0">
  <h2 class="sub">{{ __('shop.write_us') }}</h2>
  <form method="post" action="{{ lr('contacts.store') }}" class="card fstep">@csrf
    @if ($errors->any())<div class="err-box">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    <label class="fld"><span>{{ __('shop.name') }}</span><input name="name" class="input" required value="{{ old('name', auth()->user()?->name) }}" autocomplete="name"></label>
    <div class="row2">
      <label class="fld"><span>{{ __('shop.email') }}</span><input name="email" type="email" class="input" required value="{{ old('email', auth()->user()?->email) }}" autocomplete="email"></label>
      <label class="fld"><span>{{ __('shop.phone') }}</span><input name="phone" type="tel" class="input" value="{{ old('phone', auth()->user()?->phone) }}" autocomplete="tel"></label>
    </div>
    <label class="fld"><span>{{ __('shop.message') }}</span><textarea name="message" class="input" rows="5" required>{{ old('message') }}</textarea></label>
    <label class="check"><input type="checkbox" name="consent" value="1" required><span>{{ __('shop.consent') }}</span></label>
    @include('theme::partials.bot')
    <button class="btn btn-gold">{{ __('shop.send') }}</button>
  </form>
</section>
@endsection
