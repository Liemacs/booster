<?php

// Centrul de ajutor demo (app/Livewire/Faq): grupuri de întrebări și răspunsurile lor.

return [
    'tabs' => [
        'questions' => 'Întrebări',
        'preview' => 'Cum îl văd cititorii',
    ],

    'stats' => [
        'questions' => 'Întrebări',
        'published' => 'Publicate',
        'helpful' => 'Au găsit răspunsul util',
        'review' => 'Au nevoie de un răspuns mai bun',
    ],

    'fields' => [
        'group' => 'Grup',
        'status' => 'Status',
        'question' => 'Întrebare',
        'answer' => 'Răspuns',
        'group_name' => 'Nume',
        'icon' => 'Iconiță',
    ],

    'sections' => [
        'place' => 'Unde apare',
        'text' => 'Întrebare și răspuns',
    ],

    'status_hints' => [
        'published' => 'În centrul de ajutor.',
        'draft' => 'O vede doar echipa.',
    ],

    'actions' => [
        'edit' => 'Editează',
        'publish' => 'Publică',
        'unpublish' => 'Înapoi la ciornă',
        'delete' => 'Șterge',
        'edit_group' => 'Redenumește grupul',
        'delete_group' => 'Șterge grupul',
    ],

    'search' => 'Caută în întrebări și răspunsuri',
    'needs_review_filter' => 'Au nevoie de un răspuns mai bun',
    'needs_review' => 'Are nevoie de un răspuns mai bun',
    'empty_title' => 'Nicio întrebare încă',
    'empty_description' => 'Începe cu un grup — Primii pași, Facturare — apoi adaugă întrebările lui.',
    'no_match' => 'Nicio întrebare nu se potrivește.',
    'group_empty' => 'Încă nicio întrebare în acest grup.',
    'questions_count' => ':count întrebare|:count întrebări|:count de întrebări',
    'views' => ':count vizualizare|:count vizualizări|:count de vizualizări',
    'helpful_share' => ':share l-au găsit util',
    'group_actions' => 'Acțiuni pentru :group',
    'question_actions' => 'Acțiuni pentru „:question”',
    'move_to' => 'Mută în',
    'read_in' => 'Citește în',
    'untitled' => 'Fără titlu',
    'group_placeholder' => 'Alege un grup',

    'new_group' => 'Grup nou',
    'edit_group' => 'Redenumește grupul',
    'create_group' => 'Creează grupul',
    'new_question' => 'Întrebare nouă',
    'edit_question' => 'Editează întrebarea',
    'add_question' => 'Adaugă o întrebare',
    'create' => 'Adaugă întrebarea',
    'save' => 'Salvează',

    'gone' => 'Întrebarea nu mai există.',
    'created' => '„:question” a fost adăugată.',
    'saved' => '„:question” a fost salvată.',
    'published_one' => '„:question” a fost publicată.',
    'unpublished_one' => '„:question” e din nou ciornă.',
    'moved' => '„:question” a fost mutată în :group.',
    'deleted' => '„:question” a fost ștearsă.',
    'confirm_delete' => 'Ștergi „:question”?',
    'confirm_delete_message' => 'Dispare definitiv din centrul de ajutor, cu tot ce au spus cititorii despre ea.',
    'group_created' => 'Grupul „:group” a fost creat.',
    'group_saved' => 'Grupul „:group” a fost salvat.',
    'group_deleted' => 'Grupul „:group” a fost șters.',
    'group_in_use_title' => '„:group” încă are întrebări',
    'group_in_use' => 'Mută-le în alt grup sau șterge-le mai întâi.',
    'confirm_delete_group' => 'Ștergi grupul „:group”?',
    'confirm_delete_group_message' => 'Nu are întrebări, deci nimic altceva nu se schimbă.',
];
