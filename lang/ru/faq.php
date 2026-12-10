<?php

// Демо-центр помощи (app/Livewire/Faq): группы вопросов и ответы на них.

return [
    'tabs' => [
        'questions' => 'Вопросы',
        'preview' => 'Как видят читатели',
    ],

    'stats' => [
        'questions' => 'Вопросы',
        'published' => 'Опубликовано',
        'helpful' => 'Сочли ответ полезным',
        'review' => 'Нужен ответ получше',
    ],

    'fields' => [
        'group' => 'Группа',
        'status' => 'Статус',
        'question' => 'Вопрос',
        'answer' => 'Ответ',
        'group_name' => 'Название',
        'icon' => 'Иконка',
    ],

    'sections' => [
        'place' => 'Где показывается',
        'text' => 'Вопрос и ответ',
    ],

    'status_hints' => [
        'published' => 'В центре помощи.',
        'draft' => 'Видит только команда.',
    ],

    'actions' => [
        'edit' => 'Редактировать',
        'publish' => 'Опубликовать',
        'unpublish' => 'Вернуть в черновики',
        'delete' => 'Удалить',
        'edit_group' => 'Переименовать группу',
        'delete_group' => 'Удалить группу',
    ],

    'search' => 'Поиск по вопросам и ответам',
    'needs_review_filter' => 'Нужен ответ получше',
    'needs_review' => 'Нужен ответ получше',
    'empty_title' => 'Вопросов пока нет',
    'empty_description' => 'Начните с группы — Первые шаги, Оплата, — затем добавьте её вопросы.',
    'no_match' => 'Ни один вопрос не подходит.',
    'group_empty' => 'В этой группе пока нет вопросов.',
    'questions_count' => ':count вопрос|:count вопроса|:count вопросов',
    'views' => ':count просмотр|:count просмотра|:count просмотров',
    'helpful_share' => ':share сочли полезным',
    'group_actions' => 'Действия для «:group»',
    'question_actions' => 'Действия для «:question»',
    'move_to' => 'Перенести в',
    'read_in' => 'Читать на',
    'untitled' => 'Без названия',
    'group_placeholder' => 'Выберите группу',

    'new_group' => 'Новая группа',
    'edit_group' => 'Переименовать группу',
    'create_group' => 'Создать группу',
    'new_question' => 'Новый вопрос',
    'edit_question' => 'Редактировать вопрос',
    'add_question' => 'Добавить вопрос',
    'create' => 'Добавить вопрос',
    'save' => 'Сохранить',

    'gone' => 'Этого вопроса больше нет.',
    'created' => '«:question» добавлен.',
    'saved' => '«:question» сохранён.',
    'published_one' => '«:question» опубликован.',
    'unpublished_one' => '«:question» снова черновик.',
    'moved' => '«:question» перенесён в «:group».',
    'deleted' => '«:question» удалён.',
    'confirm_delete' => 'Удалить «:question»?',
    'confirm_delete_message' => 'Он навсегда исчезнет из центра помощи вместе с отзывами читателей.',
    'group_created' => 'Группа «:group» создана.',
    'group_saved' => 'Группа «:group» сохранена.',
    'group_deleted' => 'Группа «:group» удалена.',
    'group_in_use_title' => 'В «:group» ещё есть вопросы',
    'group_in_use' => 'Сначала перенесите их в другую группу или удалите.',
    'confirm_delete_group' => 'Удалить группу «:group»?',
    'confirm_delete_group_message' => 'В ней нет вопросов, поэтому больше ничего не изменится.',
];
