<?php

// Допълва българския превод на Filament с липсващите редове.
return [
    'loading' => 'Зареждане...',
    'result_count' => '{0} Няма резултати|{1} :count резултат|[2,*] :count резултата',
    'default_model_label' => 'запис',
    'column_manager' => [
        'heading' => 'Колони',
        'actions' => ['apply' => ['label' => 'Приложи'], 'reset' => ['label' => 'Върни първоначалните'], 'move_up' => ['label' => 'Премести :column нагоре'], 'move_down' => ['label' => 'Премести :column надолу'], 'reorder' => ['label' => 'Пренареди колоната']],
    ],
    'columns' => [
        'actions' => ['label' => 'Действие|Действия'],
        'icon' => ['boolean' => ['true' => 'Да', 'false' => 'Не']],
        'editable' => ['saving' => 'Запазване...', 'saved' => 'Запазено.', 'failure' => 'Записът не се потвърди. Презаредете страницата и опитайте пак.', 'unavailable' => 'Този запис вече не може да се редактира.'],
        'select' => ['loading_message' => 'Зареждане...', 'no_options_message' => 'Няма възможности.', 'no_search_results_message' => 'Нищо не отговаря на търсенето.', 'placeholder' => 'Изберете', 'searching_message' => 'Търсене...', 'search_prompt' => 'Пишете, за да търсите...'],
    ],
    'actions' => ['reorder_record' => ['label' => 'Пренареди :key'], 'move_record_up' => ['label' => 'Премести :label нагоре'], 'move_record_down' => ['label' => 'Премести :label надолу']],
    'filters' => ['select' => ['relationship' => ['empty_option_label' => 'Няма']]],
    'reordering' => ['position' => ':label, място :position от :count.', 'moved' => ':label е на място :position от :count.'],
];
