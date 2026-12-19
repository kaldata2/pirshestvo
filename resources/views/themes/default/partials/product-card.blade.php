<article class="card product">
  <a href="{{ lr('product', $product->slug) }}" class="product-img">
    @if ($img = $product->imageUrl())<img src="{{ $img }}" alt="{{ $product->tr('name') }}" loading="lazy">@else<span class="photo photo-empty" aria-hidden="true">@include('partials.logo', ['tag' => false])</span>@endif
    @if ($product->isOnSale())<span class="tag tag-sale">-{{ round(100 - $product->price_cents * 100 / $product->compare_at_cents) }}%</span>@elseif ($product->is_new)<span class="tag">{{ __('shop.new') }}</span>@endif
  </a>
  <div class="product-body">
    <h3><a href="{{ lr('product', $product->slug) }}">{{ $product->tr('name') }}</a></h3>
    @if ($s = $product->tr('short'))<p>{{ $s }}</p>@endif
    <div class="meta">
      @if ($product->servesText())<span>{{ $product->servesText() }}</span>@endif
      @if ($product->pieces)<span>{{ __('shop.pieces', ['count' => $product->pieces]) }}</span>@endif
      @foreach ((array) $product->diets as $d)<span class="diet">{{ __('shop.diets.'.$d) }}</span>@endforeach
    </div>
    <div class="product-foot">
      <span class="price">{{ $product->price() }} @if ($old = $product->oldPrice())<s>{{ $old }}</s>@endif</span>
      <form method="post" action="{{ lr('cart.add') }}" data-add data-track='{{ json_encode(['id' => $product->id, 'name' => $product->tr('name'), 'value' => $product->price_cents * $product->min_qty / 100, 'qty' => $product->min_qty]) }}'>@csrf<input type="hidden" name="product" value="{{ $product->id }}"><input type="hidden" name="qty" value="{{ $product->min_qty }}">
        <button class="btn btn-gold btn-sm">@include('theme::partials.icon', ['name' => 'cart', 'size' => 16]){{ __('shop.add_to_cart') }}</button>
      </form>
    </div>
  </div>
</article>
