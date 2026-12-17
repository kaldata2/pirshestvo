<?php

return [
    'label' => 'Изключи',
    'modal' => [
        'heading' => 'Изключване на приложението за кодове',
        'description' => 'Сигурни ли сте? Така профилът остава без втората проверка при влизане.',
        'form' => [
            'password' => ['label' => 'Текуща парола', 'validation_attribute' => 'текуща парола'],
            'code' => [
                'label' => 'Въведете 6-цифрения код от приложението',
                'validation_attribute' => 'код',
                'actions' => ['use_recovery_code' => ['label' => 'Използвай резервен код']],
                'messages' => ['invalid' => 'Кодът е грешен.', 'rate_limited' => 'Твърде много опити. Опитайте по-късно.'],
            ],
            'recovery_code' => [
                'label' => 'Или въведете резервен код',
                'validation_attribute' => 'резервен код',
                'messages' => ['invalid' => 'Резервният код е грешен.', 'rate_limited' => 'Твърде много опити. Опитайте по-късно.'],
            ],
        ],
        'actions' => ['submit' => ['label' => 'Изключи']],
    ],
    'notifications' => ['disabled' => ['title' => 'Приложението за кодове е изключено']],
];
