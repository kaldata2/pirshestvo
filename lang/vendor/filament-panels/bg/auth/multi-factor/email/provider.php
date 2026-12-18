<?php

// Преводи на Filament, които липсват в българския му езиков пакет.
return array (
  'management_schema' => 
  array (
    'actions' => 
    array (
      'label' => 'Кодове по имейл',
      'below_content' => 'При вход получавате временен код на имейла си.',
      'messages' => 
      array (
        'enabled' => 'Включено',
        'disabled' => 'Изключено',
      ),
    ),
  ),
  'login_form' => 
  array (
    'label' => 'Прати ми код по имейл',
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
      ),
    ),
  ),
);
