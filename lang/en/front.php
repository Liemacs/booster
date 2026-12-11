<?php

/*
| The public site’s fixed texts (labels, buttons, messages). The pages’ texts
| — headings, paragraphs — come from the admin, not from here.
*/

return [
    'skip' => 'Skip to content',
    'crumbs' => 'You are here',
    'whatsapp' => 'WhatsApp',
    'whatsapp_write' => 'Message us on WhatsApp',
    'team' => 'The Booster team',
    'clients' => 'Businesses that chose us',
    'faq' => 'Frequently asked questions',
    'stats' => 'Booster in numbers',
    'step' => 'Step :number',

    'menu' => [
        'label' => 'Main navigation',
        'home' => ':name — home page',
        'toggle' => 'Menu',
        'cta' => 'Let’s discuss your goal',
    ],

    'language' => [
        'current' => 'Site language: :language',
    ],

    'footer' => [
        'services' => 'Services',
        'agency' => 'Agency',
        'contact' => 'Contact',
        'process' => 'How we work',
        'privacy' => 'Privacy',
    ],

    'services' => [
        'index' => 'Solutions',
        'channels' => 'Channels and tools',
        'open' => 'See the service',
        'pains' => 'Sound familiar?',
        'audit' => 'Get a free audit',
        'how' => 'How it works',
        'linked' => 'They work together',
        'others' => 'Other *services*',
    ],

    'visuals' => [
        'ads' => ['label' => 'Budget goes where the leads are'],
        'website' => ['address' => 'your-business.md', 'title' => 'Your offer, clear at first sight', 'button' => 'Message on WhatsApp'],
        'crm' => ['label' => 'A lead’s journey', 'stages' => ['New lead', 'Conversation', 'Offer sent', 'Paying client ✓']],
        'seo' => ['query' => 'your service near me', 'first' => 'Your business'],
        'report' => ['label' => 'This month’s report', 'lines' => ['What you invested', 'How many leads came in', 'What we do next']],
    ],

    'cases' => [
        'seo_suffix' => 'case study',
        'featured' => 'Featured case',
        'read' => 'Read the case',
        'all' => 'All cases',
        'view' => 'See the :client case',
        'view_all' => 'See the case studies',
        'box' => 'Real projects, real numbers.',
        'website' => 'Visit :host ↗',
        'figures' => 'The case in numbers',
        'screenshot' => 'The client’s website',
        'indicator' => 'Indicator',
        'voice' => 'What the client says',
        'next' => 'What comes next',
        'others' => 'Other case studies',
    ],

    'blog' => [
        'list' => 'Articles',
        'filter' => 'Filter by topic',
        'all' => 'All',
        'count_one' => ':count article',
        'count_many' => ':count articles',
        'featured' => 'Featured article',
        'minutes' => ':count min',
        'read' => 'Read the article',
        'all_articles' => 'All articles',
        'toc' => 'Contents',
        'from_projects' => 'From our projects',
        'more' => 'More from the blog',
        'pages' => 'Blog pages',
        'newer' => 'Newer articles',
        'older' => 'Older articles',
    ],

    'process' => [
        'label' => 'The five steps',
        'previous' => 'Previous step',
        'next' => 'Next step',
        'online' => 'Online',
        'team' => 'Booster team',
        'chat' => ['title' => 'Planner', 'lines' => [['Goal', '30 bookings / month'], ['Market', 'Chișinău']]],
        'audit' => ['title' => 'Audit', 'ok' => ['Ad accounts', 'Tracking'], 'bad' => 'Long form'],
        'plan' => ['label' => '90-day plan', 'value' => '3 channels · 4 KPIs'],
        'live' => 'Campaign live',
        'cost' => ['label' => 'Cost / lead', 'value' => 'drops'],
    ],

    /*
    | The planner. The option values are also what the script (resources/js/site/planner.js)
    | decides by: translate them together. Romanian until the English site is written.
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

    // Sample data of the dashboard section, used by the page and by its script. Romanian until the English site is written.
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
        'channels' => 'How to reach us',
        'open_whatsapp' => 'Open the chat',
        'call' => 'Call now',
        'write' => 'Write an email',
        'address' => 'Address',
        'name' => 'Name',
        'name_placeholder' => 'Your name',
        'phone' => 'Phone',
        'phone_hint' => 'Digits only, for example +373 68 383 902',
        'email' => 'Email',
        'website' => 'Website or Instagram',
        'business' => 'What does your business do?',
        'message' => 'In short, what do you need?',
        'message_placeholder' => 'Example: 30 new bookings a month from Google Ads.',
        'needs' => 'What do you want to improve?',
        'budget' => 'Monthly marketing budget',
        'optional' => '(optional)',
        'consent' => 'I agree that Booster.md may use this data only to reply to me.',
        'submit' => 'Send on WhatsApp',
        'sent' => 'Your message opened in WhatsApp. We saved it on our side too.',
        'failed' => 'Your message opened in WhatsApp, but we could not save it on our side. Send it from there or try again.',
        'dialog' => [
            'open' => 'Send us a message',
            'title' => 'Write to us',
            'lead' => 'Leave your name, phone and what you need. The message reaches us by email and we get back to you soon.',
            'close' => 'Close',
            'submit' => 'Send message',
            'sending' => 'Sending…',
            'sent' => 'Thank you! We got your message and will get back to you soon.',
            'failed' => 'The message was not sent. Check your connection and try again.',
            'done_title' => 'Thank you, :name!',
            'done_title_plain' => 'Thank you!',
            'done_text' => 'Your message reached us. We will get back to you soon at the number you left.',
            'done_close' => 'Close',
            'again' => 'Send another message',
        ],
        'trap' => 'Leave empty',
        'reason' => 'Subject',
        'answers' => ['service' => 'Service', 'business' => 'Business', 'website' => 'Website or Instagram', 'needs' => 'Wants to improve', 'budget' => 'Monthly budget'],
        'whatsapp' => [
            'greeting' => 'Hi! I’d like to discuss my goal.',
            'service' => 'Service',
            'name' => 'Name',
            'phone' => 'Phone',
            'email' => 'Email',
            'website' => 'Website or Instagram',
            'needs' => 'What I want to improve',
            'business' => 'My business',
            'message' => 'What I need',
            'budget' => 'Monthly marketing budget',
        ],
        'errors' => [
            'phone' => 'Enter a valid phone number.',
            'consent' => 'Tick the consent box so we can receive your message.',
            'expired' => 'The form was open for too long. Reload the page and send it again.',
            'too_fast' => 'The form was sent too quickly. Please try again.',
            'turnstile' => 'The anti-robot check failed. Please try again.',
            'throttle' => 'You have already sent several messages. Try again in :minutes min.',
        ],
        'mail' => [
            'subject' => 'New message from the site: :name',
            'eyebrow' => 'New message from booster.md',
            'heading' => ':name wants to talk',
            'lead' => 'Sent through the website form on :date. Everything they filled in is below.',
            'date' => 'Sent',
            'open' => 'Open messages',
            'reply_hint' => 'The visitor also continued the conversation on WhatsApp.',
            'reply_form' => 'This message came from the “Write to us” window on the site, by email only.',
            'reply_email' => 'Replying to this email goes straight to :email.',
        ],
    ],

    'cookies' => [
        'columns' => ['name' => 'Name', 'type' => 'Type', 'purpose' => 'What it is for', 'duration' => 'How long it is kept'],
        'types' => ['cookie_necessary' => 'Necessary cookie', 'storage_necessary' => 'Browser data, necessary', 'cookie_analytics' => 'Analytics cookie'],
        'purposes' => [
            'session' => 'Keeps the browsing session (the form).',
            'xsrf' => 'Protects the form from submissions made on your behalf.',
            'consent' => 'Remembers your cookie choice.',
            'analytics' => 'Google Analytics: how the site is used. Only after consent.',
            'tag_manager' => 'Google Tag Manager: measuring visits and, with marketing consent, ads. Only after consent.',
        ],
        'durations' => ['analytics' => 'up to 2 years'],
        'days' => ':count day|:count days',
        'hours' => ':count hour|:count hours',
        'minutes' => ':count minute|:count minutes',
    ],

    'llms' => [
        'founded' => 'Founded in :year',
    ],

    'not_found' => [
        'title' => 'Page not found',
        'heading' => 'This page *does not exist.*',
        'text' => 'The link is wrong or the page has moved. We take clients exactly where they need to be — let us take you there too.',
        'home' => 'Back home',
        'stickers' => ['Wrong link?', 'The page has moved'],
    ],

    'gone' => [
        'title' => 'Page removed',
        'heading' => 'This page *no longer exists.*',
        'text' => 'We removed it for good. Let us take you where you need to be.',
    ],

    'errors' => [
        '419' => ['title' => 'The form has expired', 'text' => 'The page was open for too long. Reload it and send again.'],
        '500' => ['title' => 'Something went wrong', 'text' => 'We have been notified. Try again in a few minutes or message us on WhatsApp.'],
        '503' => ['title' => 'Back in a moment', 'text' => 'We are doing a short update. Try again in a few minutes.'],
    ],
];
