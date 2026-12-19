@extends('theme::layout')
@section('title', $page->tr('title'))
@section('meta_title', $page->tr('title').' - '.__('seo.page_suffix'))
@section('description', \Illuminate\Support\Str::limit(strip_tags((string) $page->tr('body')), 155))
@section('schema'){!! \App\Support\Seo::breadcrumbs([[__('shop.home'), lr('home')], [$page->tr('title'), lr('page', $page->slug)]]) !!}@endsection
@section('content')
<section class="wrap page-head"><h1>{{ $page->tr('title') }}</h1></section>
<section class="wrap prose">
  @php($body = strtr($page->tr('body'), ['{фирма}' => \App\Support\LocalText::name(setting('company.name', '[фирма]')), '{еик}' => setting('company.eik', '[ЕИК]'), '{ддс}' => setting('company.vat', '-'), '{адрес}' => \App\Support\LocalText::name(setting('company.address', '[адрес]')), '{имейл}' => setting('contact.email', '[имейл]'), '{телефон}' => setting('contact.phone', '[телефон]')]))
  @foreach (preg_split('/\R{2,}/', trim($body)) as $block)
    @if (str_starts_with($block, '## '))<h2>{{ substr($block, 3) }}</h2>@elseif ($block !== '')<p>{!! nl2br(e($block)) !!}</p>@endif
  @endforeach
</section>
@endsection
