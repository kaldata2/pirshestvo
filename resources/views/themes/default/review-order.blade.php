@extends('theme::layout')
@section('title', __('extra.rq_title'))
@section('noindex', '1')
@section('content')
<section class="wrap auth">
  <h1>{{ __('extra.rq_title') }}</h1>
  @if ($done)
    <p class="lead">{{ __('extra.rq_already') }}</p>
    <a href="{{ lr('reviews') }}" class="btn btn-gold">{{ __('extra.reviews_all') }}</a>
  @else
    <p class="muted">{{ __('extra.rq_page_text', ['number' => $order->number, 'date' => $order->delivery_date->format('d.m.Y')]) }}</p>
    <form method="post" action="{{ $action }}" class="card fstep">@csrf
      @include('theme::partials.errs')
      <fieldset class="rate">
        <legend class="lbl">{{ __('extra.review_rating') }}</legend>
        <div class="rate-in">@for ($i = 5; $i >= 1; $i--)<input type="radio" name="rating" id="rate{{ $i }}" value="{{ $i }}" @checked((int) old('rating', $rating) === $i) required><label for="rate{{ $i }}" title="{{ __('extra.review_stars', ['n' => $i]) }}">★</label>@endfor</div>
      </fieldset>
      <label class="fld"><span>{{ __('extra.review_text') }}</span><textarea name="text" class="input" rows="5" required minlength="10" maxlength="2000">{{ old('text') }}</textarea></label>
      <div class="row2">
        <label class="fld"><span>{{ __('extra.review_name') }}</span><input name="name" class="input" required maxlength="120" value="{{ old('name', $order->name) }}"></label>
        <label class="fld"><span>{{ __('extra.review_event') }}</span><input name="event" class="input" maxlength="120" value="{{ old('event') }}" placeholder="{{ __('extra.review_event_ph') }}"></label>
      </div>
      <label class="check"><input type="checkbox" name="consent" value="1" required><span>{{ __('extra.review_consent') }}</span></label>
      <button class="btn btn-gold btn-block">{{ __('extra.review_send') }}</button>
    </form>
  @endif
</section>
@endsection
