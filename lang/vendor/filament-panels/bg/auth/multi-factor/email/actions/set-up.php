<?php

// Преводи на Filament, които липсват в българския му езиков пакет.
return array (
  'label' => 'Включи',
  'modal' => 
  array (
    'heading' => 'Включване на кодове по имейл',
    'description' => 'При всеки вход и при важни действия ще въвеждате 6-цифрен код, който ви пращаме по имейл. Проверете пощата си за код, за да завършите.',
    'form' => 
    array (
      'code' => 
      array (
        'label' => 'Въведете 6-цифрения код, който ви пратихме по имейл',
        'validation_attribute' => 'код',
        'actions' => 
        array (
          'resend' => 
          array (
            'label' => 'Прати нов код по имейл',
            'notifications' => 
            array (
              'resent' => 
              array (
                'title' => 'Пратихме ви нов код по имейл',
              ),
              'throttled' => 
              array (
                'title' => 'Твърде много нови кодове. Изчакайте малко, преди да поискате друг.',
              ),
            ),
          ),
        ),
        'messages' => 
        array (
          'invalid' => 'Кодът е грешен.',
          'rate_limited' => 'Твърде много опити. Опитайте по-късно.',
        ),
      ),
    ),
    'actions' => 
    array (
      'submit' => 
      array (
        'label' => 'Включи кодовете по имейл',
      ),
    ),
  ),
  'notifications' => 
  array (
    'enabled' => 
    array (
      'title' => 'Кодовете по имейл са включени',
    ),
  ),
);
