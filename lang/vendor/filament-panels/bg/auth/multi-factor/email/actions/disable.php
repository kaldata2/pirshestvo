<?php

// Преводи на Filament, които липсват в българския му езиков пакет.
return array (
  'label' => 'Изключи',
  'modal' => 
  array (
    'heading' => 'Изключване на кодовете по имейл',
    'description' => 'Сигурни ли сте, че искате да спрете кодовете по имейл? Така профилът губи една защита.',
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
        'label' => 'Изключи кодовете по имейл',
      ),
    ),
  ),
  'notifications' => 
  array (
    'disabled' => 
    array (
      'title' => 'Кодовете по имейл са изключени',
    ),
  ),
);
