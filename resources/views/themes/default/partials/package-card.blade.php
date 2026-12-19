<article class="card product package-card">
  <a href="{{ lr('package', $package->slug) }}" class="product-img">
    @if ($img = $package->imageUrl())<img src="{{ $img }}" alt="{{ $package->tr('name') }}" loading="lazy">@else<span class="photo photo-empty" aria-hidden="true">@include('partials.logo', ['tag' => false])</span>@endif
    <span class="tag">{{ __('extra.pkg_tag') }}</span>
  </a>
  <div class="product-body">
    <h3><a href="{{ lr('package', $package->slug) }}">{{ $package->tr('name') }}</a></h3>
    @if ($s = $package->tr('short'))<p>{{ $s }}</p>@endif
    <div class="meta"><span>{{ __('extra.pkg_from_persons', ['n' => $package->min_persons]) }}</span><span>{{ trans_choice('extra.pkg_courses', $package->slots->count(), ['n' => $package->slots->count()]) }}</span></div>
    <div class="product-foot">
      <span class="price">{{ __('extra.per_person', ['sum' => $package->price()]) }}</span>
      <a href="{{ lr('package', $package->slug) }}" class="btn btn-gold btn-sm">{{ __('extra.pkg_choose') }}</a>
    </div>
  </div>
</article>
