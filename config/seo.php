<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Roboții numiți în robots.txt
    |--------------------------------------------------------------------------
    |
    | nume → permis din oficiu? Crawlerele motoarelor AI și ale căutării sunt
    | permise explicit; cele agresive sunt oprite. Din admin (SEO → Roboți)
    | se poate schimba fiecare în parte; ce nu este în listă urmează regula
    | generală („*”: permis).
    |
    */

    'bots' => [
        'GPTBot' => true,
        'OAI-SearchBot' => true,
        'ChatGPT-User' => true,
        'ClaudeBot' => true,
        'Claude-User' => true,
        'Claude-SearchBot' => true,
        'PerplexityBot' => true,
        'Perplexity-User' => true,
        'Google-Extended' => true,
        'Applebot-Extended' => true,
        'Bingbot' => true,
        'CCBot' => true,
        'Meta-ExternalAgent' => true,

        'Bytespider' => false,
        'MJ12bot' => false,
        'DotBot' => false,
        'BLEXBot' => false,
        'PetalBot' => false,
        'DataForSeoBot' => false,
        'Barkrowler' => false,
    ],

    /*
    | Roboții ale căror vizite se notează (SEO → Vizitele roboților): cei ai
    | motoarelor AI și cei doi mari ai căutării. Se recunosc după numele din
    | User-Agent. Vizitele se țin `bot_log_days` zile.
    */

    'tracked_bots' => [
        'GPTBot', 'OAI-SearchBot', 'ChatGPT-User',
        'ClaudeBot', 'Claude-User', 'Claude-SearchBot',
        'PerplexityBot', 'Perplexity-User',
        'Meta-ExternalAgent', 'CCBot', 'Amazonbot', 'Applebot', 'Bytespider',
        'GoogleOther', 'Googlebot', 'Bingbot',
    ],

    'bot_log_days' => 60,

    /*
    | IndexNow: la publicare sau modificare, adresa se trimite motoarelor care
    | îl susțin (Bing, Yandex, Seznam…). Cheia vine din admin (SEO) sau din
    | INDEXNOW_KEY; fără cheie nu se trimite nimic.
    */

    'indexnow' => [
        'endpoint' => 'https://api.indexnow.org/indexnow',
        'key' => env('INDEXNOW_KEY'),
    ],

];
