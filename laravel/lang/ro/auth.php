<?php

return [
    'failed' => 'Datele de autentificare nu se potrivesc.',
    'password' => 'Parola nu este corectă.',
    'throttle' => 'Prea multe încercări. Încearcă din nou peste :seconds secunde.',
    'suspended' => 'Contul este suspendat. Scrie unui administrator.',
    'password_rules' => 'Cel puțin 12 caractere, cu litere și cifre.',

    'fields' => [
        'name' => 'Nume',
        'email' => 'Email',
        'password' => 'Parolă',
        'role' => 'Rol',
    ],

    'roles' => [
        'administrator' => 'Administrator',
        'editor' => 'Editor',
        'viewer' => 'Doar vizualizare',
    ],

    'code' => [
        'next_step' => 'După parolă, îți trimitem pe email un cod de șase cifre.',
        'wrong' => 'Codul nu este corect sau a expirat. După cinci încercări greșite trebuie cerut unul nou.',
    ],

    'mail' => [
        'greeting' => 'Bună, :name!',
        'greeting_plain' => 'Bună!',
        'invitation' => [
            'subject' => 'Contul tău în panoul de administrare — :app',
            'intro' => 'Ți-a fost creat un cont în panoul de administrare :app. Pentru a intra, alege-ți întâi parola.',
            'action' => 'Alege parola',
            'expires' => 'Linkul este valabil :minutes minute. Dacă expiră, cere unul nou din pagina de autentificare („Ai uitat parola?”).',
            'outro' => 'La fiecare autentificare vei primi pe această adresă un cod de șase cifre.',
        ],
        'expires' => 'Codul este valabil :minutes minute și poate fi folosit o singură dată.',
        'login_code' => [
            'subject' => 'Codul tău de autentificare — :app',
            'intro' => 'Cineva a introdus parola contului tău în panoul de administrare. Pentru a termina autentificarea, scrie codul:',
            'outro' => 'Dacă nu ai fost tu, parola ta este cunoscută de altcineva: schimb-o cât mai repede.',
        ],
        'email_change' => [
            'subject' => 'Confirmă adresa de email — :app',
            'intro' => 'Pentru a confirma această adresă pentru contul tău, scrie codul:',
            'outro' => 'Dacă nu ai cerut tu schimbarea, ignoră acest mesaj.',
        ],
        'reset' => [
            'subject' => 'Alege o parolă nouă — :app',
            'intro' => 'Am primit o cerere de schimbare a parolei pentru contul tău din :app.',
            'action' => 'Alege o parolă nouă',
            'expires' => 'Linkul este valabil :minutes minute.',
            'outro' => 'Dacă nu ai cerut tu schimbarea, nu trebuie să faci nimic: parola rămâne cea veche.',
        ],
    ],
];
