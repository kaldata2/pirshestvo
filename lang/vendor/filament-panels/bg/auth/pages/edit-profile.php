<?php

// Преводи на Filament, които липсват в българския му езиков пакет.
return array (
  'form' => 
  array (
    'password' => 
    array (
      'validation_attribute' => 'парола',
    ),
    'password_confirmation' => 
    array (
      'validation_attribute' => 'повторение на паролата',
    ),
    'current_password' => 
    array (
      'label' => 'Сегашна парола',
      'below_content' => 'За сигурност потвърдете паролата си, за да продължите.',
      'validation_attribute' => 'сегашна парола',
    ),
  ),
  'multi_factor_authentication' => 
  array (
    'label' => 'Двуфакторен вход',
  ),
  'notifications' => 
  array (
    'email_change_verification_sent' => 
    array (
      'title' => 'Искането за смяна на имейла е изпратено',
      'body' => 'Изпратихме писмо до :email. Отворете го, за да потвърдите смяната.',
    ),
    'throttled' => 
    array (
      'title' => 'Твърде много опити. Опитайте отново след :seconds секунди.',
      'body' => 'Опитайте отново след :seconds секунди.',
    ),
  ),
);
