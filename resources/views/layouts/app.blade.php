<!doctype html>
<html lang="bg">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Пиршество - кетъринг за събития')</title>
<meta name="description" content="@yield('description', 'Кетъринг за събития: хапки, плата и менюта за празници у дома, в офиса и на всяко събитие. Поръчка онлайн и доставка.')">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0E1D18">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Forum&family=Manrope:wght@400;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body>
<header class="hdr">
  <div class="wrap hdr-in">
    <a href="#" class="burger" aria-label="Меню">@include('partials.icon', ['name' => 'menu'])</a>
    <a href="{{ route('home') }}" class="brand" aria-label="Пиршество - начало">@include('partials.logo')</a>
    <nav class="nav" aria-label="Основно меню">
      <a href="#">Меню</a><a href="#">Събития</a><a href="#">Офис кетъринг</a><a href="#">Галерия</a><a href="#">Контакти</a>
    </nav>
    <div class="hdr-right">
      <span class="phone">[ТЕЛЕФОН]</span>
      <a href="#" class="cart" aria-label="Количка, 0 артикула">@include('partials.icon', ['name' => 'cart'])<span class="badge">0</span></a>
    </div>
  </div>
</header>
<main>
@yield('content')
</main>
<footer class="ftr">
  <div class="wrap ftr-in">
    <div class="ftr-col"><span class="brand small">@include('partials.logo')</span><span>Кетъринг за събития и всеки повод</span></div>
    <div class="ftr-col"><strong>Поръчки</strong><a href="#">Меню</a><a href="#">Събития</a><a href="#">Офис кетъринг</a></div>
    <div class="ftr-col"><strong>Информация</strong><a href="#">Доставка и зони</a><a href="#">Общи условия</a><a href="#">Поверителност</a></div>
    <div class="ftr-col"><strong>Контакти</strong><span>[ТЕЛЕФОН]</span><span>[ИМЕЙЛ]</span><span>София</span></div>
  </div>
</footer>
</body>
</html>
