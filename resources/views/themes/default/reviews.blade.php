@extends('theme::layout')
@section('title', __('extra.reviews_title'))
@section('meta_title', __('seo.reviews_title'))
@section('description', __('seo.reviews_desc'))
@php($crumbs = [[__('shop.home'), lr('home')], [__('extra.reviews_title'), lr('reviews')]])
@section('schema'){!! \App\Support\Seo::breadcrumbs($crumbs) !!}{!! \App\Support\Seo::reviews($reviews) !!}@endsection

@section('content')
@include('theme::partials.crumbs')
<section class="wrap page-head">
  <h1>{{ __('extra.reviews_title') }}</h1>
  <p class="muted">{{ __('extra.reviews_lead') }}</p>
  @if ($stats['count'])<p class="rating-sum">@include('theme::partials.stars', ['n' => $stats['avg']]) <strong>{{ number_format($stats['avg'], 1, ',', '') }}</strong> <span class="muted">· {{ trans_choice('extra.reviews_count', $stats['count'], ['n' => $stats['count']]) }}</span></p>@endif
</section>

<section class="wrap reviews-grid">
  @forelse ($reviews as $r)
    @include('theme::partials.review-card', ['r' => $r])
  @empty
    <p class="empty">{{ __('extra.reviews_empty') }}</p>
  @endforelse
</section>
@if ($reviews->hasPages())<div class="wrap pager">{{ $reviews->links() }}</div>@endif

<section class="wrap auth" id="write">
  <h2 class="sub">{{ __('extra.review_write') }}</h2>
  <form method="post" action="{{ lr('reviews.store') }}" class="card fstep" novalidate>@csrf
    <fieldset class="rate">
      <legend>{{ __('extra.review_rating') }}</legend>
      <div class="rate-in">@for ($i = 5; $i >= 1; $i--)<input type="radio" name="rating" id="rate{{ $i }}" value="{{ $i }}" @checked((int) old('rating', 5) === $i)><label for="rate{{ $i }}" title="{{ __('extra.review_stars', ['n' => $i]) }}">★</label>@endfor</div>
      @include('theme::partials.err', ['f' => 'rating'])
    </fieldset>
    <div class="row2">
      <label class="fld"><span>{{ __('extra.review_name') }}</span><input name="name" class="input" required maxlength="120" value="{{ old('name', auth()->user()?->name) }}" autocomplete="name" @error('name') aria-invalid="true" @enderror>@include('theme::partials.err', ['f' => 'name'])</label>
      <label class="fld"><span>{{ __('extra.review_event') }}</span><input name="event" class="input" maxlength="120" placeholder="{{ __('extra.review_event_ph') }}" value="{{ old('event') }}"></label>
    </div>
    <label class="fld"><span>{{ __('extra.review_text') }}</span><textarea name="text" class="input" rows="5" required minlength="10" maxlength="2000" @error('text') aria-invalid="true" @enderror>{{ old('text') }}</textarea>@include('theme::partials.err', ['f' => 'text'])</label>
    <label class="fld"><span>{{ __('extra.review_email') }}</span><input name="email" type="email" class="input" value="{{ old('email', auth()->user()?->email) }}" autocomplete="email" @error('email') aria-invalid="true" @enderror>@include('theme::partials.err', ['f' => 'email'])</label>
    <label class="check"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))><span>{{ __('extra.review_consent') }}</span></label>
    @include('theme::partials.err', ['f' => 'consent'])
    @include('theme::partials.bot')
    <button class="btn btn-gold">{{ __('extra.review_send') }}</button>
  </form>
</section>
@endsection
