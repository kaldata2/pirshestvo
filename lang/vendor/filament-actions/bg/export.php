<?php

// Преводи на Filament, които липсват в българския му езиков пакет.
return array (
  'label' => 'Изтегли :label',
  'modal' => 
  array (
    'heading' => 'Изтегляне на :label',
    'form' => 
    array (
      'columns' => 
      array (
        'label' => 'Колони',
        'actions' => 
        array (
          'select_all' => 
          array (
            'label' => 'Избери всички',
          ),
          'deselect_all' => 
          array (
            'label' => 'Премахни избора',
          ),
        ),
        'form' => 
        array (
          'is_enabled' => 
          array (
            'label' => ':column - включена',
          ),
          'label' => 
          array (
            'label' => 'Заглавие на :column',
          ),
        ),
      ),
    ),
    'actions' => 
    array (
      'export' => 
      array (
        'label' => 'Изтегли',
      ),
    ),
  ),
  'notifications' => 
  array (
    'completed' => 
    array (
      'title' => 'Файлът е готов',
      'actions' => 
      array (
        'download_csv' => 
        array (
          'label' => 'Изтегли .csv',
        ),
        'download_xlsx' => 
        array (
          'label' => 'Изтегли .xlsx',
        ),
      ),
    ),
    'max_rows' => 
    array (
      'title' => 'Твърде много редове',
      'body' => 'Наведнъж може най-много 1 ред.|Наведнъж може най-много :count реда.',
    ),
    'no_columns' => 
    array (
      'title' => 'Няма избрани колони',
      'body' => 'Изберете поне една колона.',
    ),
    'started' => 
    array (
      'title' => 'Изтеглянето започна',
      'body' => 'Подготвяме 1 ред. Ще получите известие с връзка за изтегляне, когато е готово.|Подготвяме :count реда. Ще получите известие с връзка за изтегляне, когато е готово.',
    ),
  ),
  'file_name' => 'izvlechenie-:export_id-:model',
);
