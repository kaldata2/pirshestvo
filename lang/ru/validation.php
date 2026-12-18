<?php

return [
    'required' => 'Поле «:attribute» обязательно.',
    'required_if' => 'Поле «:attribute» обязательно.',
    'email' => 'Введите корректный e-mail.',
    'accepted' => 'Необходимо принять «:attribute».',
    'integer' => '«:attribute» должно быть числом.',
    'min' => ['numeric' => '«:attribute» должно быть не меньше :min.', 'string' => 'Пароль должен быть не короче :min символов.'],
    'max' => ['numeric' => '«:attribute» должно быть не больше :max.', 'string' => '«:attribute» слишком длинное.'],
    'in' => 'Выберите допустимое значение «:attribute».',
    'date_format' => 'Неверная дата или время.',
    'exists' => 'Выберите допустимое значение «:attribute».',
    'after' => 'Дата должна быть в будущем.',
    'unique' => 'Профиль с таким e-mail уже существует.',
    'confirmed' => 'Пароли не совпадают.',
    'current_password' => 'Неверный пароль.',
    'required_with' => 'Введите текущий пароль.',
    'password' => ['uncompromised' => 'Этот пароль попал в утечку данных на другом сайте и небезопасен. Выберите другой.'],
    'attributes' => ['name' => 'имя', 'phone' => 'телефон', 'email' => 'e-mail', 'address' => 'адрес', 'terms' => 'условия', 'guests' => 'число гостей', 'date' => 'день', 'slot' => 'время', 'zone' => 'район', 'payment' => 'оплата'],
];
