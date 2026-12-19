<figure class="card review" @if ($r->locale && $r->locale !== app()->getLocale()) lang="{{ $r->locale }}" @endif>
  @include('theme::partials.stars', ['n' => $r->rating])
  <blockquote>{{ $r->text }}</blockquote>
  <figcaption><strong>{{ $r->name }}</strong>@if ($r->event)<span class="muted"> · {{ $r->event }}</span>@endif@if ($r->order_id)<span class="verified" title="{{ __('extra.rq_verified_t') }}">@include('theme::partials.icon', ['name' => 'check', 'size' => 13]){{ __('extra.rq_verified') }}</span>@endif</figcaption>
</figure>
