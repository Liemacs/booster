<?php

declare(strict_types=1);

return [

    /*
    | Limbile site-ului public, în ordinea în care apar în comutator. Fiecare
    | are prefixul ei în adresă (/ro/…, /en/…). `og` este valoarea pentru
    | og:locale, `hreflang` cea pentru <link rel="alternate">.
    | Limbile de conținut din admin (config/dashboard.php → content_locales)
    | trebuie să fie aceleași.
    */
    'locales' => [
        'ro' => ['name' => 'Română', 'hreflang' => 'ro', 'og' => 'ro_RO'],
        'en' => ['name' => 'English', 'hreflang' => 'en', 'og' => 'en_US'],
    ],

    // Limba implicită: cea obligatorie în formulare și ținta lui x-default.
    'default_locale' => 'ro',

    /*
    | Site-ul poate fi indexat? În producție da. Oriunde altundeva (local,
    | un server de probă) paginile primesc „noindex”, iar robots.txt închide
    | tot — ca o copie de lucru să nu ajungă în Google. Se poate forța din
    | .env cu SITE_INDEXABLE=true|false.
    */
    'indexable' => (bool) env('SITE_INDEXABLE', env('APP_ENV') === 'production'),

    // Țara firmei (cod ISO), pentru adresa din datele structurate.
    'country' => 'MD',

    /*
    | Segmentele de adresă ale secțiunilor, pe limbi. Adresele elementelor se
    | compun din acestea și din slug-urile lor traduse: /ro/servicii/{serviciu},
    | /ro/studii-de-caz/{caz}, /ro/blog/{articol}.
    */
    'segments' => [
        'ro' => ['services' => 'servicii', 'cases' => 'studii-de-caz', 'articles' => 'blog'],
        'en' => ['services' => 'services', 'cases' => 'case-studies', 'articles' => 'blog'],
    ],

    // Câte articole apar pe o pagină a blogului.
    'articles_per_page' => 12,

    // Paginile de text legate în rândul mic din subsol, în această ordine (doar cele publicate).
    'footer_policies' => ['privacy', 'cookies'],

    // Alegerea pentru cookie-uri se ține minte în browser atâtea zile.
    'consent_days' => 180,

];
