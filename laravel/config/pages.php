<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Câmpurile paginilor cu structură fixă
|--------------------------------------------------------------------------
|
| Structura fiecărei pagini vine din designul site-ului; din admin se schimbă
| doar textele și imaginile. Aici se spune ce câmpuri are fiecare șablon:
| secțiune → câmp → tip.
|
|   line        un rând de text, pe limbi
|   text        mai multe rânduri, pe limbi (la titluri: *cuvânt* = portocaliu)
|   rich        text formatat (paragrafe, liste, linkuri), pe limbi
|   full        text formatat cu titluri și imagini (paginile de text)
|   image       o imagine din biblioteca media
|   icon        o pictogramă a site-ului (App\Enums\SiteIcon)
|   toggle      da / nu
|   ['type' => 'list', 'max' => 6, 'fields' => ['title' => 'line', …]]
|               rânduri repetate, adăugate și ordonate din admin
|               → $page->rows('rules.items'); o listă cu un singur câmp
|               „text" → $page->lines('hero.stickers')
|
| Valorile se păstrează în pages.content sub cheia „secțiune.câmp"
| (de ex. „hero.title") și se citesc cu $page->text('hero.title').
|
*/

// Antetul unei secțiuni (componenta x-site.section-head).
$head = ['eyebrow' => 'line', 'title' => 'text', 'lead' => 'text'];

// Chenarul punctat de la sfârșit (componenta x-site.cta).
$cta = ['title' => 'text', 'text' => 'text', 'button' => 'line'];

// O listă de texte simple, câte unul pe rând.
$lines = static fn (int $max): array => ['type' => 'list', 'max' => $max, 'fields' => ['text' => 'line']];

// Pictogramă, titlu și text (regulile, avantajele).
$reasons = static fn (int $max): array => ['type' => 'list', 'max' => $max, 'fields' => ['icon' => 'icon', 'title' => 'line', 'text' => 'text']];

return [

    'templates' => [

        'home' => [
            'hero' => ['title' => 'text', 'lead' => 'text', 'button' => 'line', 'link' => 'line'],
            'clients' => ['eyebrow' => 'line'],
            'services' => [...$head, 'button' => 'line'],
            'process' => [...$head, 'steps' => ['type' => 'list', 'max' => 5, 'fields' => ['title' => 'line', 'text' => 'text', 'tag' => 'line']], 'button' => 'line'],
            'stats' => ['items' => ['type' => 'list', 'max' => 3, 'fields' => ['value' => 'line', 'title' => 'line', 'text' => 'text']]],
            'planner' => [...$head, 'questions' => $lines(6), 'note' => 'line'],
            // „Nu mai cauți trei furnizori": apare doar cu „Se vede" pornit.
            'system' => ['visible' => 'toggle', ...$head, 'button' => 'line', 'steps' => ['type' => 'list', 'max' => 4, 'fields' => ['label' => 'line', 'text' => 'line']]],
            'dashboard' => $head,
            'rules' => ['eyebrow' => 'line', 'title' => 'text', 'items' => $reasons(6)],
            'cases' => ['eyebrow' => 'line', 'title' => 'line', 'button' => 'line'],
            'faq' => ['eyebrow' => 'line', 'title' => 'line'],
            'cta' => $cta,
        ],

        // Pagina „Servicii" și textele comune ale paginilor de serviciu (după „chain").
        'services' => [
            'hero' => [...$head, 'button' => 'line', 'link' => 'line', 'note' => 'line'],
            'chain' => ['eyebrow' => 'line', 'title' => 'text', 'items' => ['type' => 'list', 'max' => 4, 'fields' => ['title' => 'line', 'text' => 'text']], 'button' => 'line'],
            'cta' => $cta,
            'solve' => ['eyebrow' => 'line', 'title' => 'text'],
            'stages' => ['eyebrow' => 'line', 'title' => 'text'],
            'why' => ['eyebrow' => 'line', 'title' => 'text', 'items' => $reasons(5)],
            'form' => $head,
            'planner' => ['title' => 'line', 'text' => 'line'],
        ],

        'cases' => [
            'hero' => ['title' => 'text', 'lead' => 'text'],
            'cta' => $cta,
            'case_cta' => $cta,
        ],

        'articles' => [
            'hero' => $head,
            'cta' => $cta,
            'article_cta' => $cta,
        ],

        'contact' => [
            'hero' => [...$head, 'button' => 'line', 'link' => 'line', 'stickers' => $lines(3)],
            'channels' => ['whatsapp_label' => 'line', 'whatsapp_text' => 'line', 'email_text' => 'line'],
            'form' => [...$head, 'steps' => ['type' => 'list', 'max' => 5, 'fields' => ['title' => 'line', 'text' => 'line']], 'needs' => $lines(8), 'budgets' => $lines(6)],
            'faq' => ['eyebrow' => 'line', 'title' => 'text'],
        ],

        // Paginile de text (confidențialitate); fiecare Titlu 2 devine o secțiune.
        'text' => [
            'hero' => ['eyebrow' => 'line', 'title' => 'text', 'lead' => 'text'],
            'body' => ['text' => 'full'],
        ],

        // Politica de cookie-uri: ca o pagină de text; lista cookie-urilor se pune singură.
        'cookies' => [
            'hero' => ['eyebrow' => 'line', 'title' => 'text', 'lead' => 'text'],
            'body' => ['text' => 'full'],
        ],

    ],

];
