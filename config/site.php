<?php

/*
| Основни настройки на сайта. Всичко, което зависи от език или дизайн, е тук.
|
| languages - езиците на сайта. Първият е основният (без префикс в адреса).
|   Нов език: ред тук + папка lang/<код> (копие на lang/en, преведено). Нищо друго.
|   money - как се пише сума на този език (знакът преди/след, интервал, десетичен знак, хиляди).
| theme - активният дизайн (папка resources/views/themes/<име> и public/themes/<име>).
|   Нов дизайн: копие на папката default и смяна на настройката в админ панела.
*/
return [
    'brand' => env('SITE_BRAND', 'Пиршество'),

    'default_language' => 'bg',

    'languages' => [
        'bg' => ['name' => 'Български', 'flag' => 'bg', 'money' => ['symbol' => 'after', 'space' => true, 'decimal' => ',', 'group' => ' ']],
        'en' => ['name' => 'English', 'flag' => 'gb', 'money' => ['symbol' => 'before', 'space' => false, 'decimal' => '.', 'group' => ',']],
        'de' => ['name' => 'Deutsch', 'flag' => 'de', 'money' => ['symbol' => 'after', 'space' => true, 'decimal' => ',', 'group' => '.']],
        'fr' => ['name' => 'Français', 'flag' => 'fr', 'money' => ['symbol' => 'after', 'space' => true, 'decimal' => ',', 'group' => ' ']],
        'ru' => ['name' => 'Русский', 'flag' => 'ru', 'money' => ['symbol' => 'after', 'space' => true, 'decimal' => ',', 'group' => ' ']],
        'uk' => ['name' => 'Українська', 'flag' => 'ua', 'money' => ['symbol' => 'after', 'space' => true, 'decimal' => ',', 'group' => ' ']],
        'tr' => ['name' => 'Türkçe', 'flag' => 'tr', 'money' => ['symbol' => 'before', 'space' => false, 'decimal' => ',', 'group' => '.']],
    ],

    'currency' => ['code' => 'EUR', 'symbol' => '€'],

    'themes' => [
        'default' => 'Изумрудено и злато',
    ],

    // 14-те алергена по Регламент (ЕС) 1169/2011
    'allergens' => ['gluten', 'crustaceans', 'eggs', 'fish', 'peanuts', 'soy', 'milk', 'nuts', 'celery', 'mustard', 'sesame', 'sulphites', 'lupin', 'molluscs'],

    'diets' => ['vegetarian', 'vegan', 'gluten_free', 'lactose_free', 'spicy'],
];
