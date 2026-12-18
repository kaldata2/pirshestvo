<?php

return [
    'required' => '":attribute" alanı zorunludur.',
    'required_if' => '":attribute" alanı zorunludur.',
    'email' => 'Geçerli bir e-posta girin.',
    'accepted' => '":attribute" kabul edilmelidir.',
    'integer' => '":attribute" sayı olmalıdır.',
    'min' => ['numeric' => '":attribute" en az :min olmalıdır.', 'string' => 'Şifre en az :min karakter olmalıdır.'],
    'max' => ['numeric' => '":attribute" en fazla :max olabilir.', 'string' => '":attribute" çok uzun.'],
    'in' => '":attribute" için geçerli bir değer seçin.',
    'date_format' => 'Geçersiz tarih veya saat.',
    'exists' => '":attribute" için geçerli bir değer seçin.',
    'after' => 'Tarih gelecekte olmalıdır.',
    'unique' => 'Bu e-postayla zaten bir hesap var.',
    'confirmed' => 'Şifreler eşleşmiyor.',
    'current_password' => 'Şifre hatalı.',
    'required_with' => 'Mevcut şifrenizi girin.',
    'password' => ['uncompromised' => 'Bu şifre başka bir sitedeki veri sızıntısında ortaya çıktı ve güvenli değil. Başka bir şifre seçin.'],
    'attributes' => ['name' => 'ad', 'phone' => 'telefon', 'email' => 'e-posta', 'address' => 'adres', 'terms' => 'şartlar', 'guests' => 'misafir sayısı', 'date' => 'gün', 'slot' => 'saat', 'zone' => 'bölge', 'payment' => 'ödeme'],
];
