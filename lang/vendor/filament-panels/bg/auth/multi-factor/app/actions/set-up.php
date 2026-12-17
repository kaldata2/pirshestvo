<?php

return [
    'label' => 'Настрой',
    'modal' => [
        'heading' => 'Настройка на приложение за кодове',
        'description' => <<<'BLADE'
            Нужно ви е приложение като Google Authenticator (<x-filament::link href="https://itunes.apple.com/us/app/google-authenticator/id388497605" target="_blank">iPhone</x-filament::link>, <x-filament::link href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank">Android</x-filament::link>).
            BLADE,
        'content' => [
            'qr_code' => ['instruction' => 'Сканирайте този QR код с приложението:', 'alt' => 'QR код за сканиране с приложението'],
            'text_code' => ['instruction' => 'Или въведете този код ръчно:', 'messages' => ['copied' => 'Копирано']],
            'recovery_codes' => ['instruction' => 'Запазете тези резервни кодове на сигурно място. Показват се само веднъж и ще ви трябват, ако загубите достъп до приложението:'],
        ],
        'form' => [
            'password' => ['label' => 'Текуща парола', 'validation_attribute' => 'текуща парола'],
            'code' => [
                'label' => 'Въведете 6-цифрения код от приложението',
                'validation_attribute' => 'код',
                'below_content' => 'Този код ще се иска при всяко влизане и при важни действия.',
                'messages' => ['invalid' => 'Кодът е грешен.', 'rate_limited' => 'Твърде много опити. Опитайте по-късно.'],
            ],
        ],
        'actions' => ['submit' => ['label' => 'Включи']],
    ],
    'notifications' => ['enabled' => ['title' => 'Двуфакторният вход е включен']],
];
