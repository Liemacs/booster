<?php

return [
    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',
    'suspended' => 'This account is suspended. Write to an administrator.',
    'password_rules' => 'At least 12 characters, with letters and numbers.',

    'fields' => [
        'name' => 'Name',
        'email' => 'Email',
        'password' => 'Password',
        'role' => 'Role',
    ],

    'roles' => [
        'administrator' => 'Administrator',
        'editor' => 'Editor',
        'viewer' => 'View only',
    ],

    'code' => [
        'next_step' => 'After the password, we email you a six-digit code.',
        'wrong' => 'That code is wrong or has expired. After five wrong tries a new one is needed.',
    ],

    'mail' => [
        'greeting' => 'Hello, :name!',
        'greeting_plain' => 'Hello!',
        'invitation' => [
            'subject' => 'Your account in the administration panel — :app',
            'intro' => 'An account was created for you in the :app administration panel. To get in, first choose your password.',
            'action' => 'Choose a password',
            'expires' => 'The link is good for :minutes minutes. If it expires, ask for a new one on the sign-in page ("Forgot your password?").',
            'outro' => 'Each time you sign in, a six-digit code will be sent to this address.',
        ],
        'expires' => 'The code is good for :minutes minutes and works once.',
        'login_code' => [
            'subject' => 'Your sign-in code — :app',
            'intro' => 'Someone typed your account’s password in the administration panel. To finish signing in, type this code:',
            'outro' => 'If it was not you, someone else knows your password: change it as soon as you can.',
        ],
        'email_change' => [
            'subject' => 'Confirm your email address — :app',
            'intro' => 'To confirm this address for your account, type this code:',
            'outro' => 'If you did not ask for this change, ignore this message.',
        ],
        'reset' => [
            'subject' => 'Choose a new password — :app',
            'intro' => 'We received a request to change the password of your :app account.',
            'action' => 'Choose a new password',
            'expires' => 'The link is good for :minutes minutes.',
            'outro' => 'If you did not ask for this, there is nothing to do: your password stays as it is.',
        ],
    ],
];
