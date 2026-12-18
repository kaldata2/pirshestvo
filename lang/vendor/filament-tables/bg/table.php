<?php

// Преводи на Filament, които липсват в българския му езиков пакет.
return array (
  'loading' => 'Зареждане...',
  'result_count' => '{0} Няма резултати|{1} :count резултат|[2,*] :count резултата',
  'default_model_label' => 'запис',
  'column_manager' => 
  array (
    'heading' => 'Колони',
    'actions' => 
    array (
      'apply' => 
      array (
        'label' => 'Приложи',
      ),
      'reset' => 
      array (
        'label' => 'Върни първоначалните',
      ),
      'move_up' => 
      array (
        'label' => 'Премести :column нагоре',
      ),
      'move_down' => 
      array (
        'label' => 'Премести :column надолу',
      ),
      'reorder' => 
      array (
        'label' => 'Пренареди колоната',
      ),
    ),
    'position' => 'Място :position от :count.',
    'position_in_group' => 'Място :position от :count в :group.',
    'reordered' => ':column е преместена на място :position от :count.',
    'reordered_deferred' => ':column е преместена на място :position от :count. Натиснете „Приложи“, за да запазите.',
    'reordered_in_group' => ':column е преместена на място :position от :count в :group.',
    'reordered_in_group_deferred' => ':column е преместена на място :position от :count в :group. Натиснете „Приложи“, за да запазите.',
  ),
  'columns' => 
  array (
    'actions' => 
    array (
      'label' => 'Действие|Действия',
    ),
    'icon' => 
    array (
      'boolean' => 
      array (
        'true' => 'Да',
        'false' => 'Не',
      ),
    ),
    'editable' => 
    array (
      'saving' => 'Запазване...',
      'saved' => 'Запазено.',
      'failure' => 'Записът не се потвърди. Презаредете страницата и опитайте пак.',
      'unavailable' => 'Този запис вече не може да се редактира.',
    ),
    'select' => 
    array (
      'loading_message' => 'Зареждане...',
      'no_options_message' => 'Няма възможности.',
      'no_search_results_message' => 'Нищо не отговаря на търсенето.',
      'placeholder' => 'Изберете',
      'searching_message' => 'Търсене...',
      'search_prompt' => 'Пишете, за да търсите...',
    ),
  ),
  'actions' => 
  array (
    'reorder_record' => 
    array (
      'label' => 'Пренареди :key',
    ),
    'move_record_up' => 
    array (
      'label' => 'Премести :label нагоре',
    ),
    'move_record_down' => 
    array (
      'label' => 'Премести :label надолу',
    ),
    'toggle_record_content' => 
    array (
      'label' => 'Разгъни/свий :key',
    ),
  ),
  'filters' => 
  array (
    'select' => 
    array (
      'relationship' => 
      array (
        'empty_option_label' => 'Няма',
      ),
    ),
  ),
  'reordering' => 
  array (
    'position' => ':label, място :position от :count.',
    'moved' => ':label е на място :position от :count.',
  ),
);
