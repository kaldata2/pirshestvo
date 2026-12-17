@php($nets = array_filter(['facebook' => setting('social.facebook'), 'instagram' => setting('social.instagram'), 'tiktok' => setting('social.tiktok'), 'youtube' => setting('social.youtube')]))
@if ($nets)
<div class="social">
  @foreach ($nets as $net => $url)
    <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($net) }}" title="{{ ucfirst($net) }}">@include('theme::partials.social-icon', ['net' => $net])</a>
  @endforeach
</div>
@endif
