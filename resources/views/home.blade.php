@extends('layouts.app')

@section('content')
<section class="wrap hero">
  <div class="hero-text">
    <span class="eyebrow">КЕТЪРИНГ ЗА СЪБИТИЯ</span>
    <h1>Всеки повод заслужава пиршество</h1>
    <p class="lead">Хапки, плата и цели менюта за празници у дома, офиса и големи събития. Поръчвате онлайн, ние приготвяме и доставяме.</p>
    <div class="btns">
      <a href="#" class="btn btn-gold">Поръчай онлайн</a>
      <a href="#" class="btn btn-line">Оферта за събитие</a>
    </div>
    <ul class="perks">
      <li>@include('partials.icon', ['name' => 'truck', 'size' => 18])Доставка до вашия адрес</li>
      <li>@include('partials.icon', ['name' => 'leaf', 'size' => 18])Алергени при всяко ястие</li>
      <li>@include('partials.icon', ['name' => 'doc', 'size' => 18])Фактура за фирми</li>
    </ul>
  </div>
  <div class="photo hero-photo" role="img" aria-label="Маса с хапки">Снимка на маса с хапки</div>
</section>

@php
$paths = [
  ['plate', 'Готови плата', 'Изберете хапки и плата, добавете ги в количката и посочете дата и час за доставка.', 'Към менюто'],
  ['glass', 'Сватби и събития', 'Кажете ни броя гости и вида на събитието. Веднага ще видите ориентировъчна цена.', 'Направи оферта'],
  ['case', 'Офис кетъринг', 'Закуски, обеди и коктейли за екипа, с фактура и повторна поръчка с едно натискане.', 'За фирми'],
];
$products = [
  ['Плато солени хапки', 'Канапета, тарталети и брускети'],
  ['Мини тарталети с крем сирене', 'Със сьомга, песто и сушени домати'],
  ['Плато сирена и колбаси', 'Подбрани сирена, прошуто, плодове'],
  ['Сладки хапки', 'Мини еклери, макарони и плодови тарталети'],
];
@endphp

<section class="wrap grid3 paths">
  @foreach ($paths as [$icon, $title, $text, $link])
  <a href="#" class="card path">
    <span class="ico">@include('partials.icon', ['name' => $icon])</span>
    <h3>{{ $title }}</h3>
    <p>{{ $text }}</p>
    <span class="more">{{ $link }} →</span>
  </a>
  @endforeach
</section>

<section class="wrap block">
  <div class="block-head">
    <h2>Най-поръчвани</h2>
    <a href="#" class="more">Цялото меню →</a>
  </div>
  <div class="grid4">
    @foreach ($products as [$name, $desc])
    <article class="card product">
      <div class="photo" role="img" aria-label="{{ $name }}">Снимка на ястието</div>
      <div class="product-body">
        <h3>{{ $name }}</h3>
        <p>{{ $desc }}</p>
        <div class="product-foot">
          <span class="price">[ЦЕНА] €</span>
          <a href="#" class="btn btn-gold btn-sm">В количката</a>
        </div>
      </div>
    </article>
    @endforeach
  </div>
</section>

<section class="wrap block">
  <div class="calc">
    <div>
      <h2>Планирате събитие?</h2>
      <p class="muted">Попълнете три полета и вижте ориентировъчна цена на гост още сега.</p>
    </div>
    <form class="calc-form" action="#" onsubmit="return false">
      <label>Вид събитие<span class="field">Фирмено парти</span></label>
      <label>Брой гости<span class="field">60</span></label>
      <label>Дата<span class="field">24.01.2027</span></label>
      <button class="btn btn-gold" type="submit">Изчисли оферта</button>
    </form>
  </div>
</section>
@endsection
