<?php

declare(strict_types=1);

return [

    /*
    | Originalele încărcate stau pe un disc privat (în afara public/); în
    | public ajung doar variantele procesate (AVIF, WebP și un format de
    | rezervă), generate prin coadă.
    */
    'original_disk' => 'local',
    'original_directory' => 'media/originals',
    'public_disk' => 'public',
    'public_directory' => 'media',

    // Ce se acceptă la încărcare — verificat după conținutul real al fișierului, nu după extensie. Fără SVG.
    'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    'max_upload_kb' => (int) env('MEDIA_MAX_UPLOAD_KB', 20480),
    'max_pixels' => 60_000_000,

    // Lățimile generate (px). Se păstrează doar cele care nu depășesc originalul și limita presetului.
    'widths' => [160, 320, 480, 640, 960, 1280, 1920, 2560],

    /*
    | La ce servește imaginea decide cât de mare are rost să fie generată.
    | `photo`: fotografii și capturi de pagină; `card`: cardurile pătrate;
    | `logo`: logo-urile încărcate ale clienților.
    */
    'presets' => [
        'photo' => ['max_width' => 2560],
        'card' => ['max_width' => 1280],
        'logo' => ['max_width' => 480],
    ],

    // Calitatea fiecărui format (0–100). `avif_speed`: 0 = cel mai mic fișier, 10 = cel mai rapid.
    'quality' => ['avif' => 55, 'webp' => 78, 'jpeg' => 82],
    'avif_speed' => 7,

];
