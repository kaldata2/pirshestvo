<?php

return [
    'required' => 'Поле «:attribute» обов\'язкове.',
    'required_if' => 'Поле «:attribute» обов\'язкове.',
    'email' => 'Введіть коректний e-mail.',
    'accepted' => 'Потрібно прийняти «:attribute».',
    'integer' => '«:attribute» має бути числом.',
    'min' => ['numeric' => '«:attribute» має бути не менше :min.', 'string' => 'Пароль має бути не коротший за :min символів.'],
    'max' => ['numeric' => '«:attribute» має бути не більше :max.', 'string' => '«:attribute» задовге.'],
    'in' => 'Оберіть допустиме значення «:attribute».',
    'date_format' => 'Невірна дата або час.',
    'exists' => 'Оберіть допустиме значення «:attribute».',
    'after' => 'Дата має бути в майбутньому.',
    'unique' => 'Профіль із таким e-mail вже існує.',
    'confirmed' => 'Паролі не збігаються.',
    'current_password' => 'Невірний пароль.',
    'required_with' => 'Введіть поточний пароль.',
    'password' => ['uncompromised' => 'Цей пароль потрапив у витік даних на іншому сайті й небезпечний. Оберіть інший.'],
    'attributes' => ['name' => 'ім\'я', 'phone' => 'телефон', 'email' => 'e-mail', 'address' => 'адреса', 'terms' => 'умови', 'guests' => 'кількість гостей', 'date' => 'день', 'slot' => 'час', 'zone' => 'район', 'payment' => 'оплата'],
];
