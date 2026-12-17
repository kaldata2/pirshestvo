@extends('theme::layout')
@section('title', $page->tr('title'))
@section('content')
<section class="wrap page-head"><h1>{{ $page->tr('title') }}</h1></section>
<section class="wrap prose">
  @foreach (preg_split('/\R{2,}/', trim($page->tr('body'))) as $block)
    @if (str_starts_with($block, '## '))<h2>{{ substr($block, 3) }}</h2>@elseif ($block !== '')<p>{!! nl2br(e($block)) !!}</p>@endif
  @endforeach
</section>
@endsection
