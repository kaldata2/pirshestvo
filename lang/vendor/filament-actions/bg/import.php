<?php

// Преводи на Filament, които липсват в българския му езиков пакет.
return array (
  'label' => 'Качи :label',
  'modal' => 
  array (
    'heading' => 'Качване на :label',
    'form' => 
    array (
      'file' => 
      array (
        'label' => 'Файл',
        'placeholder' => 'Качете CSV файл',
        'rules' => 
        array (
          'duplicate_columns' => '{0} Файлът не може да има повече от една колона без заглавие.|{1,*} Файлът не може да има повтарящи се заглавия на колони: :columns.',
        ),
      ),
      'columns' => 
      array (
        'label' => 'Колони',
        'placeholder' => 'Изберете колона',
      ),
    ),
    'actions' => 
    array (
      'download_example' => 
      array (
        'label' => 'Изтегли примерен CSV файл',
      ),
      'import' => 
      array (
        'label' => 'Качи',
      ),
    ),
  ),
  'notifications' => 
  array (
    'completed' => 
    array (
      'title' => 'Качването завърши',
      'actions' => 
      array (
        'download_failed_rows_csv' => 
        array (
          'label' => 'Изтегли сведения за неуспешния ред|Изтегли сведения за неуспешните редове',
        ),
      ),
    ),
    'max_rows' => 
    array (
      'title' => 'Файлът е твърде голям',
      'body' => 'Наведнъж може най-много 1 ред.|Наведнъж може най-много :count реда.',
    ),
    'started' => 
    array (
      'title' => 'Качването започна',
      'body' => 'Обработваме 1 ред.|Обработваме :count реда.',
    ),
  ),
  'example_csv' => 
  array (
    'file_name' => ':importer-primer',
  ),
  'failure_csv' => 
  array (
    'file_name' => 'kachvane-:import_id-:csv_name-greshki',
    'error_header' => 'грешка',
    'system_error' => 'Системна грешка, свържете се с поддръжката.',
    'column_mapping_required_for_new_record' => 'Колоната :attribute не е свързана с колона от файла, а е задължителна за нови записи.',
  ),
);
