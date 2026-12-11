<?php

/*
| Textele fixe ale site-ului public (etichete, butoane, mesaje). Textele
| paginilor — titluri, paragrafe — vin din admin, nu de aici.
*/

return [
    'skip' => 'Sari la conținut',
    'crumbs' => 'Ești aici',
    'whatsapp' => 'WhatsApp',
    'whatsapp_write' => 'Scrie-ne pe WhatsApp',
    'team' => 'Echipa Booster',
    'clients' => 'Afaceri care ne-au ales',
    'faq' => 'Întrebări frecvente',
    'stats' => 'Booster în cifre',
    'step' => 'Pasul :number',

    'menu' => [
        'label' => 'Navigația principală',
        'home' => ':name — pagina principală',
        'toggle' => 'Meniu',
        'cta' => 'Discutăm obiectivul tău',
    ],

    'language' => [
        'current' => 'Limba site-ului: :language',
    ],

    'footer' => [
        'services' => 'Servicii',
        'agency' => 'Agenția',
        'contact' => 'Contact',
        'process' => 'Cum lucrăm',
        'privacy' => 'Confidențialitate',
    ],

    'services' => [
        'index' => 'Soluțiile',
        'channels' => 'Canale și instrumente',
        'open' => 'Vezi serviciul',
        'pains' => 'Sună cunoscut?',
        'audit' => 'Cere un audit gratuit',
        'how' => 'Cum funcționează',
        'linked' => 'Se leagă între ele',
        'others' => 'Alte *servicii*',
    ],

    'visuals' => [
        'ads' => ['label' => 'Bugetul merge pe ce aduce cereri'],
        'website' => ['address' => 'afacerea-ta.md', 'title' => 'Oferta ta, clară din prima', 'button' => 'Scrie pe WhatsApp'],
        'crm' => ['label' => 'Drumul unei cereri', 'stages' => ['Cerere nouă', 'Discuție', 'Ofertă trimisă', 'Client plătitor ✓']],
        'seo' => ['query' => 'serviciul tău lângă mine', 'first' => 'Afacerea ta'],
        'report' => ['label' => 'Raportul lunii', 'lines' => ['Cât ai investit', 'Câte cereri au venit', 'Ce facem mai departe']],
    ],

    'cases' => [
        'seo_suffix' => 'studiu de caz',
        'featured' => 'Cazul principal',
        'read' => 'Citește cazul',
        'all' => 'Toate cazurile',
        'view' => 'Vezi cazul :client',
        'view_all' => 'Vezi studiile de caz',
        'box' => 'Proiecte reale, cifre reale.',
        'website' => 'Vezi :host ↗',
        'figures' => 'Cifrele cazului',
        'screenshot' => 'Site-ul clientului',
        'indicator' => 'Indicator',
        'voice' => 'Ce spune clientul',
        'next' => 'Cum decurge',
        'others' => 'Alte studii de caz',
    ],

    'blog' => [
        'list' => 'Articole',
        'filter' => 'Filtrează după subiect',
        'all' => 'Toate',
        'count_one' => ':count articol',
        'count_many' => ':count articole',
        'featured' => 'Articol recomandat',
        'minutes' => ':count min',
        'read' => 'Citește articolul',
        'all_articles' => 'Toate articolele',
        'toc' => 'Cuprins',
        'from_projects' => 'Din proiectele noastre',
        'more' => 'Mai multe din blog',
        'pages' => 'Paginile blogului',
        'newer' => 'Articole mai noi',
        'older' => 'Articole mai vechi',
    ],

    'process' => [
        'label' => 'Cei cinci pași',
        'previous' => 'Pasul anterior',
        'next' => 'Pasul următor',
        'online' => 'Online',
        'team' => 'echipa Booster',
        'chat' => ['title' => 'Planificator', 'lines' => [['Obiectiv', '30 programări / lună'], ['Piață', 'Chișinău']]],
        'audit' => ['title' => 'Audit', 'ok' => ['Conturi Ads', 'Tracking'], 'bad' => 'Formular lung'],
        'plan' => ['label' => 'Plan pe 90 de zile', 'value' => '3 canale · 4 KPI'],
        'live' => 'Campanie live',
        'cost' => ['label' => 'Cost / cerere', 'value' => 'scade'],
    ],

    /*
    | Planificatorul. Valorile opțiunilor sunt și cele după care scriptul
    | (resources/js/site/planner.js) alege planul: se schimbă împreună.
    */
    'planner' => [
        'plan' => 'Planul tău de start',
        'live' => 'generat acum',
        'channels' => 'Canale recomandate',
        'steps' => 'Primii pași',
        'kpi' => 'Cifra pe care o urmărim',
        'language' => 'Limba campaniilor',
        'send' => 'Trimite planul pe WhatsApp ↗',
        'choices' => [
            'a' => ['label' => 'Ce tip de afacere ai?', 'default' => 'Servicii locale', 'options' => ['Servicii locale', 'Auto', 'Magazin online', 'B2B / Construcții', 'Educație']],
            'm' => ['label' => 'Unde sunt clienții tăi?', 'default' => 'Moldova', 'options' => ['Moldova', 'România / UE', 'SUA']],
            'g' => ['label' => 'Ce vrei să obții?', 'default' => 'Mai multe cereri', 'options' => ['Mai multe cereri', 'Vânzări online', 'Lansare nouă']],
            'b' => ['label' => 'Buget lunar de reclame', 'default' => '€500–1.500', 'options' => ['Sub €500', '€500–1.500', 'Peste €1.500']],
        ],
        'first' => [
            'channels' => ['Google Search', 'Meta Ads'],
            'steps' => ['Audit și tracking corect, zilele 1–3', 'Landing cu WhatsApp și prima campanie, zilele 4–10', 'CRM cu follow-up automat și raport lunar, luna 1'],
            'kpi' => 'Cost per cerere',
            'language' => 'Română / rusă',
        ],
    ],

    // Datele exemplu ale panoului: le folosesc și pagina, și scriptul taburilor.
    'dashboard' => [
        'label' => 'Ce vezi în dashboard',
        'next' => 'Acțiunea următoare',
        'step' => 'Pas',
        'due' => 'Termen',
        'owner' => 'Responsabil: echipa Booster',
        'tabs' => [
            [
                'aTitle' => 'Campanie',
                'aRows' => [['label' => 'Denumire', 'value' => 'Programări PDR'], ['label' => 'Status', 'value' => '● Activă', 'badge' => true], ['label' => 'Perioadă', 'value' => '01.10 – 31.10']],
                'bTitle' => 'Buget', 'bBig' => '1.200 EUR', 'bNote' => 'buget lunar de reclame · rămas 380 EUR', 'bw' => 68,
                'next' => 'Test anunț nou', 'when' => '3 zile',
            ],
            [
                'aTitle' => 'Cereri',
                'aRows' => [['label' => 'Noi azi', 'value' => '4'], ['label' => 'În lucru', 'value' => '9'], ['label' => 'Programate', 'value' => '6']],
                'bTitle' => 'Cost / cerere', 'bBig' => '~$39', 'bNote' => 'media pe cerere · iulie 2026', 'bw' => 45,
                'next' => 'Follow-up automat', 'when' => 'azi',
            ],
            [
                'aTitle' => 'Conținut',
                'aRows' => [['label' => 'Creative active', 'value' => '6'], ['label' => 'Aprobate', 'value' => '4 / 6'], ['label' => 'Format', 'value' => 'Video + imagine']],
                'bTitle' => 'Producție', 'bBig' => '4 din 6', 'bNote' => 'creative livrate luna aceasta', 'bw' => 66,
                'next' => 'Video nou pentru Reels', 'when' => '5 zile',
            ],
            [
                'aTitle' => 'Rezultate',
                'aRows' => [['label' => 'Cereri', 'value' => '25'], ['label' => 'Apeluri', 'value' => '79'], ['label' => 'CPC', 'value' => '$1.59']],
                'bTitle' => 'Investiție', 'bBig' => '$882', 'bNote' => 'Google Ads · luna trecută', 'bw' => 80,
                'next' => 'Raport lunar AI', 'when' => '1 a lunii',
            ],
        ],
    ],

    'contact' => [
        'channels' => 'Cum ne contactezi',
        'open_whatsapp' => 'Deschide conversația',
        'call' => 'Sună acum',
        'write' => 'Scrie un email',
        'address' => 'Adresă',
        'name' => 'Nume',
        'name_placeholder' => 'Numele tău',
        'phone' => 'Telefon',
        'phone_hint' => 'Doar cifre, de exemplu +373 68 383 902',
        'email' => 'Email',
        'website' => 'Website sau Instagram',
        'business' => 'Cu ce se ocupă afacerea ta?',
        'message' => 'Pe scurt, de ce ai nevoie?',
        'message_placeholder' => 'Exemplu: 30 de programări noi pe lună din Google Ads.',
        'needs' => 'Ce vrei să îmbunătățești?',
        'budget' => 'Buget lunar de marketing',
        'optional' => '(opțional)',
        'consent' => 'Sunt de acord ca Booster.md să folosească aceste date doar ca să îmi răspundă.',
        'submit' => 'Trimite pe WhatsApp',
        'sent' => 'Mesajul s-a deschis în WhatsApp. L-am salvat și la noi.',
        'failed' => 'Mesajul s-a deschis în WhatsApp, dar nu l-am putut salva la noi. Trimite-l de acolo sau încearcă din nou.',
        'dialog' => [
            'open' => 'Scrie-ne un mesaj',
            'title' => 'Scrie-ne',
            'lead' => 'Lasă numele, telefonul și ce ai nevoie. Mesajul ajunge la noi pe email și te contactăm cât mai repede.',
            'close' => 'Închide',
            'submit' => 'Trimite mesajul',
            'sending' => 'Se trimite…',
            'sent' => 'Mulțumim! Am primit mesajul și te contactăm cât mai repede.',
            'failed' => 'Mesajul nu a plecat. Verifică internetul și încearcă din nou.',
            'done_title' => 'Mulțumim, :name!',
            'done_title_plain' => 'Mulțumim!',
            'done_text' => 'Mesajul tău a ajuns la noi. Te contactăm cât mai repede la numărul pe care ni l-ai lăsat.',
            'done_close' => 'Închide',
            'again' => 'Trimite alt mesaj',
        ],
        'trap' => 'Lasă necompletat',
        'reason' => 'Subiect',
        'answers' => ['service' => 'Serviciul', 'business' => 'Afacerea', 'website' => 'Website sau Instagram', 'needs' => 'Vrea să îmbunătățească', 'budget' => 'Buget lunar'],
        'whatsapp' => [
            'greeting' => 'Bună! Vreau să discutăm obiectivul.',
            'service' => 'Serviciu',
            'name' => 'Nume',
            'phone' => 'Telefon',
            'email' => 'Email',
            'website' => 'Website sau Instagram',
            'needs' => 'Ce vreau să îmbunătățesc',
            'business' => 'Afacerea mea',
            'message' => 'De ce am nevoie',
            'budget' => 'Buget lunar de marketing',
        ],
        'errors' => [
            'phone' => 'Scrie un număr de telefon valid.',
            'consent' => 'Bifează acordul ca să putem primi mesajul.',
            'expired' => 'Formularul a stat deschis prea mult. Reîncarcă pagina și trimite din nou.',
            'too_fast' => 'Formularul a fost trimis prea repede. Încearcă din nou.',
            'turnstile' => 'Verificarea anti-robot nu a reușit. Încearcă din nou.',
            'throttle' => 'Ai trimis deja mai multe mesaje. Încearcă din nou peste :minutes min.',
        ],
        'mail' => [
            'subject' => 'Mesaj nou de pe site: :name',
            'eyebrow' => 'Mesaj nou de pe booster.md',
            'heading' => ':name vrea să discutăm',
            'lead' => 'Trimis prin formularul de pe site pe :date. Mai jos e tot ce a completat.',
            'date' => 'Trimis',
            'open' => 'Deschide mesajele',
            'reply_hint' => 'Vizitatorul a continuat conversația și pe WhatsApp.',
            'reply_form' => 'Mesajul a venit din fereastra „Scrie-ne” de pe site, doar pe email.',
            'reply_email' => 'Răspunsul la acest email ajunge direct la :email.',
        ],
    ],

    'cookies' => [
        'columns' => ['name' => 'Nume', 'type' => 'Tip', 'purpose' => 'La ce folosește', 'duration' => 'Cât se păstrează'],
        'types' => ['cookie_necessary' => 'Cookie necesar', 'storage_necessary' => 'Date în browser, necesare', 'cookie_analytics' => 'Cookie de analiză'],
        'purposes' => [
            'session' => 'Ține sesiunea de navigare (formularul).',
            'xsrf' => 'Apără formularul de trimiteri făcute în numele tău.',
            'consent' => 'Ține minte alegerea ta despre cookie-uri.',
            'analytics' => 'Google Analytics: cum este folosit site-ul. Doar după acord.',
            'tag_manager' => 'Google Tag Manager: măsurarea vizitelor și, cu acordul pentru marketing, a reclamelor. Doar după acord.',
        ],
        'durations' => ['analytics' => 'cel mult 2 ani'],
        'days' => ':count zi|:count zile|:count de zile',
        'hours' => ':count oră|:count ore|:count de ore',
        'minutes' => ':count minut|:count minute|:count de minute',
    ],

    'llms' => [
        'founded' => 'Fondată în :year',
    ],

    'not_found' => [
        'title' => 'Pagina nu există',
        'heading' => 'Pagina asta *nu există.*',
        'text' => 'Linkul e greșit sau pagina s-a mutat. Noi ducem clienții exact unde trebuie — hai să te ducem și pe tine.',
        'home' => 'Înapoi acasă',
        'stickers' => ['Link greșit?', 'Pagina s-a mutat'],
    ],

    'gone' => [
        'title' => 'Pagina a fost scoasă',
        'heading' => 'Pagina asta *nu mai există.*',
        'text' => 'Am scos-o definitiv. Hai să te ducem unde trebuie.',
    ],

    'errors' => [
        '419' => ['title' => 'Formularul a expirat', 'text' => 'Pagina a stat deschisă prea mult. Reîncarc-o și trimite din nou.'],
        '500' => ['title' => 'Ceva nu a mers', 'text' => 'Am fost anunțați. Încearcă din nou peste câteva minute sau scrie-ne pe WhatsApp.'],
        '503' => ['title' => 'Revenim imediat', 'text' => 'Facem o actualizare scurtă. Încearcă din nou peste câteva minute.'],
    ],
];
