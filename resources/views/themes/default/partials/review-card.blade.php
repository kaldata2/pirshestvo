<figure class="card review">
  @include('theme::partials.stars', ['n' => $r->rating])
  <blockquote>{{ $r->text }}</blockquote>
  <figcaption><strong>{{ $r->name }}</strong>@if ($r->event)<span class="muted"> · {{ $r->event }}</span>@endif</figcaption>
</figure>
