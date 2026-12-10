<?php

// The accounts of the admin (Users) and one's own profile: the texts the
// template's demo.php does not have. Role names are in auth.php (roles).

return [
    'search' => 'Search names or emails',

    'fields' => [
        'last_login' => 'Last sign-in',
        'created' => 'Created',
        'locale' => 'Interface language',
    ],

    'actions' => [
        'suspend' => 'Suspend',
        'reactivate' => 'Reactivate',
    ],

    'locale_default' => 'The site’s default',
    'locale_hint' => 'The language of the admin and of the emails sent to this account.',
    'own_email' => 'Your own address is changed from your profile, where a code confirms it.',
    'create_description' => 'They get an email with a link to choose their password.',
    'send_password_link' => 'Send a link to choose a new password',
    'password_link_sent' => 'A link to choose a password was sent to :email',
    'last_administrator' => 'The last active administrator cannot be suspended, deleted or given another role.',

    'roles' => [
        'administrator' => 'Everything: content, media, messages, SEO, accounts and the site’s settings.',
        'editor' => 'Content, media, messages and SEO — not accounts, not the site’s settings.',
        'viewer' => 'Sees the content, media, messages and SEO, and cannot change or add anything.',
    ],

    'permissions' => [
        'users' => ['manage' => 'Manage accounts'],
        'settings' => ['manage' => 'Change the site’s settings'],
        'content' => ['manage' => 'Create and edit content', 'view' => 'See the content'],
        'media' => ['manage' => 'Manage the media library', 'view' => 'See the media library'],
        'messages' => ['manage' => 'Read and answer messages', 'view' => 'See the messages'],
        'seo' => ['manage' => 'Manage SEO and redirects', 'view' => 'See SEO and redirects'],
    ],

    'matrix_description' => 'What each role may do. Roles are part of the application, so they are not changed from here.',

    'profile' => [
        'confirm_password_title' => 'Confirm it’s you',
        'same_email' => 'This is already your address.',
        'new_email_hint' => 'We send a six-digit code there, good for :minutes minutes.',
        'two_factor_always' => 'Every sign-in asks for a code sent by email after the password. It is on for every account and cannot be turned off.',
    ],

    'sessions' => [
        'unknown_browser' => 'Unknown browser',
        'unknown_system' => 'an unknown system',
        'only_current' => 'Only this session can be shown: sessions are not kept in the database.',
    ],
];
