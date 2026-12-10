<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Imaginile fixe ale site-ului
|--------------------------------------------------------------------------
|
| Iconițele 3D, memoji-urile și avatarele: fac parte din design, deci nu
| trec prin biblioteca media. Din fiecare original
| (resources/images/originals) se fac, o singură dată, variante AVIF, WebP
| și o rezervă PNG, la lățimile de aici:
|
|   php artisan site:images
|
| Pe pagini se pun cu <x-site.img name="icons/megaphone" … />. Lățimile
| acoperă cea mai mare afișare a imaginii, la densitatea ecranului.
|
| nume → [lățimea și înălțimea originalului, lățimile variantelor]
|
*/

$icon = [[1000, 1000], [96, 192, 384]];
$memoji = [[421, 421], [128, 256, 421]];
$avatar = [[421, 421], [48, 96]];

return [

    'icons/megaphone' => $icon,
    'icons/chart' => $icon,
    'icons/clock' => $icon,
    'icons/zoom' => $icon,
    'icons/calendar' => $icon,
    'icons/video-camera' => $icon,
    'icons/fire' => $icon,
    'icons/hashtag' => [[828, 828], [96, 192, 384]],

    'creators/beard' => $memoji,
    'creators/fist' => $memoji,
    'creators/johanna' => $memoji,
    'creators/mathias' => $memoji,
    'creators/paul-party' => $memoji,
    'creators/paul-tears' => $memoji,
    'creators/sarah' => $memoji,
    'creators/wave' => $memoji,
    'creators/sad' => [[240, 307], [240]],

    'avatars/avatar-1' => $avatar,
    'avatars/avatar-2' => [[421, 437], [48, 96]],
    'avatars/avatar-3' => $avatar,
    'avatars/avatar-4' => [[421, 446], [48, 96]],
    'avatars/avatar-chat' => $avatar,

    'photos/customer' => [[1024, 1536], [480, 800, 1024]],
    'card-texture' => [[960, 540], [960]],

];
