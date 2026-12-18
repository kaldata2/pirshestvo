<?php

// Преводи на Filament, които липсват в българския му езиков пакет.
return array (
  'builder' => 
  array (
    'reordering' => 
    array (
      'item' => 'Блок',
      'position' => ':label, място :position от :count',
      'moved' => ':label е преместен на място :position от :count',
    ),
    'actions' => 
    array (
      'add' => 
      array (
        'modal' => 
        array (
          'heading' => 'Добавяне в :label',
          'actions' => 
          array (
            'add' => 
            array (
              'label' => 'Добави',
            ),
          ),
        ),
      ),
      'add_between' => 
      array (
        'modal' => 
        array (
          'heading' => 'Добавяне в :label',
          'actions' => 
          array (
            'add' => 
            array (
              'label' => 'Добави',
            ),
          ),
        ),
      ),
      'edit' => 
      array (
        'label' => 'Редактирай',
        'modal' => 
        array (
          'heading' => 'Редактиране на блок',
          'actions' => 
          array (
            'save' => 
            array (
              'label' => 'Запази',
            ),
          ),
        ),
      ),
    ),
    'block_picker' => 
    array (
      'no_search_results_message' => 'Няма блокове, които отговарят на търсенето.',
      'search_prompt' => 'Търсене на блокове',
    ),
  ),
  'checkbox_list' => 
  array (
    'required_description' => 'Изберете поне едно.',
  ),
  'color_picker' => 
  array (
    'panel_label' => 'Избор на цвят',
  ),
  'date_time_picker' => 
  array (
    'month_select' => 
    array (
      'label' => 'Месец',
    ),
    'year_input' => 
    array (
      'label' => 'Година',
    ),
    'hour_input' => 
    array (
      'label' => 'Час',
    ),
    'minute_input' => 
    array (
      'label' => 'Минута',
    ),
    'second_input' => 
    array (
      'label' => 'Секунда',
    ),
  ),
  'file_upload' => 
  array (
    'placeholder' => 'Няма качени файлове',
    'actions' => 
    array (
      'download' => 
      array (
        'label' => 'Изтегли',
      ),
      'open' => 
      array (
        'label' => 'Отвори в нов раздел',
      ),
    ),
    'editor' => 
    array (
      'label' => 'Редактор на снимки',
      'svg' => 
      array (
        'messages' => 
        array (
          'confirmation' => 'Не е препоръчително да редактирате SVG файлове, защото качеството може да пострада при промяна на размера.
 Сигурни ли сте, че искате да продължите?',
          'disabled' => 'Редактирането на SVG файлове е изключено, защото качеството може да пострада при промяна на размера.',
        ),
      ),
      'fields' => 
      array (
        'rotation' => 
        array (
          'unit' => '°',
        ),
      ),
    ),
  ),
  'key_value' => 
  array (
    'actions' => 
    array (
      'move_down' => 
      array (
        'label' => 'Надолу',
      ),
      'move_up' => 
      array (
        'label' => 'Нагоре',
      ),
    ),
    'columns' => 
    array (
      'actions' => 
      array (
        'label' => 'Действия',
      ),
      'reorder' => 
      array (
        'label' => 'Подредба',
      ),
    ),
    'reordering' => 
    array (
      'row' => 'Ред',
      'position' => ':label, място :position от :count',
      'moved' => ':label е преместен на място :position от :count',
    ),
  ),
  'markdown_editor' => 
  array (
    'file_attachments_accepted_file_types_message' => 'Позволени файлове: :values.',
    'file_attachments_max_size_message' => 'Файлът не може да е по-голям от :max KB.',
  ),
  'modal_table_select' => 
  array (
    'actions' => 
    array (
      'select' => 
      array (
        'label' => 'Избери',
        'actions' => 
        array (
          'select' => 
          array (
            'label' => 'Избери',
          ),
        ),
      ),
    ),
  ),
  'radio' => 
  array (
    'boolean' => 
    array (
      'true' => 'Да',
      'false' => 'Не',
    ),
  ),
  'repeater' => 
  array (
    'reordering' => 
    array (
      'item' => 'Елемент',
      'position' => ':label, място :position от :count',
      'moved' => ':label е преместен на място :position от :count',
    ),
    'columns' => 
    array (
      'actions' => 
      array (
        'label' => 'Действия',
      ),
      'reorder' => 
      array (
        'label' => 'Подредба',
      ),
    ),
    'actions' => 
    array (
      'add_between' => 
      array (
        'label' => 'Вмъкни между',
      ),
    ),
  ),
  'rich_editor' => 
  array (
    'actions' => 
    array (
      'attach_files' => 
      array (
        'label' => 'Качи файл',
        'modal' => 
        array (
          'heading' => 'Качване на файл',
          'form' => 
          array (
            'file' => 
            array (
              'label' => 
              array (
                'new' => 'Файл',
                'existing' => 'Смени файла',
              ),
            ),
            'alt' => 
            array (
              'label' => 
              array (
                'new' => 'Описание на снимката',
                'existing' => 'Смени описанието',
              ),
            ),
          ),
        ),
      ),
      'close_panel' => 
      array (
        'label' => 'Затвори панела',
      ),
      'custom_block' => 
      array (
        'modal' => 
        array (
          'actions' => 
          array (
            'insert' => 
            array (
              'label' => 'Вмъкни',
            ),
            'save' => 
            array (
              'label' => 'Запази',
            ),
          ),
        ),
      ),
      'grid' => 
      array (
        'label' => 'Колони',
        'modal' => 
        array (
          'heading' => 'Колони',
          'form' => 
          array (
            'preset' => 
            array (
              'label' => 'Готов вид',
              'placeholder' => 'Без',
              'options' => 
              array (
                'two' => 'Две',
                'three' => 'Три',
                'four' => 'Четири',
                'five' => 'Пет',
                'two_start_third' => 'Две (първата една трета)',
                'two_end_third' => 'Две (втората една трета)',
                'two_start_fourth' => 'Две (първата една четвърт)',
                'two_end_fourth' => 'Две (втората една четвърт)',
              ),
            ),
            'columns' => 
            array (
              'label' => 'Колони',
            ),
            'from_breakpoint' => 
            array (
              'label' => 'От ширина на екрана',
              'options' => 
              array (
                'default' => 'Всички',
                'sm' => 'Малка',
                'md' => 'Средна',
                'lg' => 'Голяма',
                'xl' => 'Много голяма',
                '2xl' => 'Най-голяма',
              ),
            ),
            'is_asymmetric' => 
            array (
              'label' => 'Две различни по ширина колони',
            ),
            'start_span' => 
            array (
              'label' => 'Ширина на първата',
            ),
            'end_span' => 
            array (
              'label' => 'Ширина на втората',
            ),
          ),
        ),
      ),
      'link' => 
      array (
        'label' => 'Връзка',
        'modal' => 
        array (
          'heading' => 'Връзка',
          'form' => 
          array (
            'url' => 
            array (
              'label' => 'Адрес',
            ),
            'should_open_in_new_tab' => 
            array (
              'label' => 'Отвори в нов раздел',
            ),
          ),
        ),
      ),
      'text_color' => 
      array (
        'label' => 'Цвят на текста',
        'modal' => 
        array (
          'heading' => 'Цвят на текста',
          'form' => 
          array (
            'color' => 
            array (
              'label' => 'Цвят',
              'options' => 
              array (
                'slate' => 'Синкавосив',
                'gray' => 'Сив',
                'zinc' => 'Цинков',
                'neutral' => 'Неутрален',
                'stone' => 'Каменен',
                'mauve' => 'Лилавосив',
                'olive' => 'Маслинен',
                'mist' => 'Мъглив',
                'taupe' => 'Сивокафяв',
                'red' => 'Червен',
                'orange' => 'Оранжев',
                'amber' => 'Кехлибарен',
                'yellow' => 'Жълт',
                'lime' => 'Резедав',
                'green' => 'Зелен',
                'emerald' => 'Изумруден',
                'teal' => 'Синьозелен',
                'cyan' => 'Циан',
                'sky' => 'Небесносин',
                'blue' => 'Син',
                'indigo' => 'Индиго',
                'violet' => 'Виолетов',
                'purple' => 'Лилав',
                'fuchsia' => 'Фуксия',
                'pink' => 'Розов',
                'rose' => 'Пепел от рози',
              ),
            ),
            'custom_color' => 
            array (
              'label' => 'Друг цвят',
            ),
          ),
        ),
      ),
    ),
    'custom_blocks' => 
    array (
      'actions' => 
      array (
        'delete' => 
        array (
          'label' => 'Изтрий блока',
        ),
        'edit' => 
        array (
          'label' => 'Редактирай блока',
        ),
      ),
      'no_search_results_message' => 'Няма блокове, които отговарят на търсенето.',
      'search_label' => 'Търсене на блокове',
      'search_prompt' => 'Търсене на блокове',
    ),
    'file_attachments_accepted_file_types_message' => 'Позволени файлове: :values.',
    'file_attachments_max_size_message' => 'Файлът не може да е по-голям от :max KB.',
    'no_merge_tag_search_results_message' => 'Няма такива полета за попълване.',
    'mentions' => 
    array (
      'no_options_message' => 'Няма възможности за избор.',
      'no_search_results_message' => 'Няма резултати.',
      'search_prompt' => 'Започнете да пишете, за да търсите',
      'searching_message' => 'Търсене...',
    ),
    'toolbar' => 
    array (
      'label' => 'Лента на редактора',
    ),
    'tools' => 
    array (
      'align_center' => 'Подравни в средата',
      'align_end' => 'Подравни вдясно',
      'align_justify' => 'Двустранно подравняване',
      'align_start' => 'Подравни вляво',
      'clear_formatting' => 'Изчисти форматирането',
      'code' => 'Код',
      'custom_blocks' => 'Блокове',
      'details' => 'Сгъваем текст',
      'h4' => 'Заглавие 4',
      'h5' => 'Заглавие 5',
      'h6' => 'Заглавие 6',
      'grid' => 'Колони',
      'grid_delete' => 'Изтрий колоните',
      'highlight' => 'Открояване',
      'horizontal_rule' => 'Хоризонтална линия',
      'lead' => 'Въвеждащ текст',
      'merge_tags' => 'Полета за попълване',
      'paragraph' => 'Абзац',
      'small' => 'Дребен текст',
      'subscript' => 'Долен индекс',
      'superscript' => 'Горен индекс',
      'table' => 'Таблица',
      'table_delete' => 'Изтрий таблицата',
      'table_add_column_before' => 'Колона отляво',
      'table_add_column_after' => 'Колона отдясно',
      'table_delete_column' => 'Изтрий колоната',
      'table_add_row_before' => 'Ред отгоре',
      'table_add_row_after' => 'Ред отдолу',
      'table_delete_row' => 'Изтрий реда',
      'table_merge_cells' => 'Слей клетките',
      'table_split_cell' => 'Раздели клетката',
      'table_toggle_header_row' => 'Заглавен ред',
      'table_toggle_header_cell' => 'Заглавна клетка',
      'text_color' => 'Цвят на текста',
    ),
    'uploading_file_message' => 'Качване на файла...',
  ),
  'select' => 
  array (
    'actions' => 
    array (
      'clear' => 
      array (
        'label' => 'Изчисти избора',
      ),
      'create_option' => 
      array (
        'label' => 'Създай',
      ),
      'edit_option' => 
      array (
        'label' => 'Редактирай',
      ),
      'remove_option' => 
      array (
        'label' => 'Премахни :label',
      ),
    ),
    'error_message' => 'Възможностите не се заредиха. Опитайте отново.',
    'no_options_message' => 'Няма възможности за избор.',
    'required_description' => 'Изберете една от възможностите.',
    'search_label' => 'Търсене',
  ),
  'tags_input' => 
  array (
    'actions' => 
    array (
      'delete' => 
      array (
        'label' => 'Изтрий',
      ),
    ),
    'tag_added' => 'Добавено: :tag',
    'tag_removed' => 'Премахнато: :tag',
  ),
  'text_input' => 
  array (
    'actions' => 
    array (
      'copy' => 
      array (
        'label' => 'Копирай',
        'message' => 'Копирано',
      ),
      'hide_password' => 
      array (
        'label' => 'Скрий паролата',
      ),
      'show_password' => 
      array (
        'label' => 'Покажи паролата',
      ),
    ),
  ),
  'toggle_buttons' => 
  array (
    'required_description' => 'Изберете поне едно.',
    'boolean' => 
    array (
      'true' => 'Да',
      'false' => 'Не',
    ),
  ),
);
