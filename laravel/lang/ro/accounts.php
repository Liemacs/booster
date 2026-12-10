<?php

// Conturile din admin (Utilizatori) și profilul propriu: textele pe care
// demo.php al templatului nu le are. Numele rolurilor sunt în auth.php (roles).

return [
    'search' => 'Caută nume sau emailuri',

    'fields' => [
        'last_login' => 'Ultima autentificare',
        'created' => 'Creat',
        'locale' => 'Limba interfeței',
    ],

    'actions' => [
        'suspend' => 'Suspendă',
        'reactivate' => 'Reactivează',
    ],

    'locale_default' => 'Cea implicită a site-ului',
    'locale_hint' => 'Limba adminului și a emailurilor trimise acestui cont.',
    'own_email' => 'Adresa ta se schimbă din profil, unde o confirmă un cod.',
    'create_description' => 'Primește pe email un link din care își alege parola.',
    'send_password_link' => 'Trimite un link pentru alegerea unei parole noi',
    'password_link_sent' => 'Linkul pentru alegerea parolei a fost trimis la :email',
    'last_administrator' => 'Ultimul administrator activ nu poate fi suspendat, șters sau trecut pe alt rol.',

    'roles' => [
        'administrator' => 'Tot: conținut, media, mesaje, SEO, conturi și setările site-ului.',
        'editor' => 'Conținut, media, mesaje și SEO — fără conturi și fără setările site-ului.',
        'viewer' => 'Vede conținutul, imaginile, mesajele și SEO, fără să poată schimba sau adăuga ceva.',
    ],

    'permissions' => [
        'users' => ['manage' => 'Administrează conturile'],
        'settings' => ['manage' => 'Schimbă setările site-ului'],
        'content' => ['manage' => 'Creează și editează conținutul', 'view' => 'Vede conținutul'],
        'media' => ['manage' => 'Administrează biblioteca media', 'view' => 'Vede biblioteca media'],
        'messages' => ['manage' => 'Citește mesajele și răspunde la ele', 'view' => 'Vede mesajele'],
        'seo' => ['manage' => 'Administrează SEO și redirecționările', 'view' => 'Vede SEO și redirecționările'],
    ],

    'matrix_description' => 'Ce poate face fiecare rol. Rolurile țin de aplicație, deci nu se schimbă de aici.',

    'profile' => [
        'confirm_password_title' => 'Confirmă că ești tu',
        'same_email' => 'Aceasta este deja adresa ta.',
        'new_email_hint' => 'Trimitem acolo un cod de șase cifre, valabil :minutes minute.',
        'two_factor_always' => 'La fiecare autentificare, după parolă se cere un cod trimis pe email. Este pornită pentru toate conturile și nu poate fi oprită.',
    ],

    'sessions' => [
        'unknown_browser' => 'Browser necunoscut',
        'unknown_system' => 'un sistem necunoscut',
        'only_current' => 'Se poate arăta doar această sesiune: sesiunile nu sunt păstrate în baza de date.',
    ],
];
