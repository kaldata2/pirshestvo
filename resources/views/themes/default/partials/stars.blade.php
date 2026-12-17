<span class="stars" role="img" aria-label="{{ __('extra.review_stars', ['n' => $n]) }}">@for ($i = 1; $i <= 5; $i++)<span @class(['on' => $i <= round($n)])>★</span>@endfor</span>
