<?php

// The demo help centre (app/Livewire/Faq): groups of questions and their answers.

return [
    'tabs' => [
        'questions' => 'Questions',
        'preview' => 'As readers see it',
    ],

    'stats' => [
        'questions' => 'Questions',
        'published' => 'Published',
        'helpful' => 'Found it helpful',
        'review' => 'Need a better answer',
    ],

    'fields' => [
        'group' => 'Group',
        'status' => 'Status',
        'question' => 'Question',
        'answer' => 'Answer',
        'group_name' => 'Name',
        'icon' => 'Icon',
    ],

    'sections' => [
        'place' => 'Where it shows',
        'text' => 'Question and answer',
    ],

    'status_hints' => [
        'published' => 'In the help centre.',
        'draft' => 'Only the team sees it.',
    ],

    'actions' => [
        'edit' => 'Edit',
        'publish' => 'Publish',
        'unpublish' => 'Back to draft',
        'delete' => 'Delete',
        'edit_group' => 'Rename the group',
        'delete_group' => 'Delete the group',
    ],

    'search' => 'Search questions and answers',
    'needs_review_filter' => 'Needs a better answer',
    'needs_review' => 'Needs a better answer',
    'empty_title' => 'No questions yet',
    'empty_description' => 'Start with a group — Getting started, Billing — then add its questions.',
    'no_match' => 'No question matches.',
    'group_empty' => 'No questions in this group yet.',
    'questions_count' => ':count question|:count questions',
    'views' => ':count view|:count views',
    'helpful_share' => ':share found it helpful',
    'group_actions' => 'Actions for :group',
    'question_actions' => 'Actions for “:question”',
    'move_to' => 'Move to',
    'read_in' => 'Read in',
    'untitled' => 'Untitled',
    'group_placeholder' => 'Choose a group',

    'new_group' => 'New group',
    'edit_group' => 'Rename group',
    'create_group' => 'Create group',
    'new_question' => 'New question',
    'edit_question' => 'Edit question',
    'add_question' => 'Add a question',
    'create' => 'Add question',
    'save' => 'Save',

    'gone' => 'This question no longer exists.',
    'created' => '“:question” added.',
    'saved' => '“:question” saved.',
    'published_one' => '“:question” published.',
    'unpublished_one' => '“:question” is a draft again.',
    'moved' => '“:question” moved to :group.',
    'deleted' => '“:question” deleted.',
    'confirm_delete' => 'Delete “:question”?',
    'confirm_delete_message' => 'It leaves the help centre for good, with what readers said about it.',
    'group_created' => 'Group “:group” created.',
    'group_saved' => 'Group “:group” saved.',
    'group_deleted' => 'Group “:group” deleted.',
    'group_in_use_title' => '“:group” still has questions',
    'group_in_use' => 'Move them to another group or delete them first.',
    'confirm_delete_group' => 'Delete the group “:group”?',
    'confirm_delete_group_message' => 'It has no questions, so nothing else changes.',
];
