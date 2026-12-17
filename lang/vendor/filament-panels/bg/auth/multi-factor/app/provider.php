<?php

return [
    'management_schema' => [
        'actions' => [
            'label' => 'Приложение за кодове',
            'below_content' => 'Приложение на телефона (например Google Authenticator) дава временен код при всяко влизане.',
            'messages' => ['enabled' => 'Включено', 'disabled' => 'Изключено'],
        ],
    ],
    'login_form' => [
        'label' => 'Код от приложението',
        'code' => [
            'label' => 'Въведете 6-цифрения код от приложението',
            'validation_attribute' => 'код',
            'actions' => ['use_recovery_code' => ['label' => 'Използвай резервен код']],
            'messages' => ['invalid' => 'Кодът е грешен.'],
        ],
        'recovery_code' => [
            'label' => 'Или въведете резервен код',
            'validation_attribute' => 'резервен код',
            'messages' => ['invalid' => 'Резервният код е грешен.'],
        ],
    ],
];
