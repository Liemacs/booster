# Booster.md — site de prezentare și panou de administrare

Laravel 13 · PHP 8.5 · MySQL 8 / MariaDB · Blade, Vite, Tailwind CSS.
Panoul de administrare este același ca la vinaria-din-vale (pornește de la `dashboard-template`: Livewire 4, Alpine, TipTap).

> Raportul de performanță, punct cu punct: [`docs/RAPORT-PERFORMANTA.md`](docs/RAPORT-PERFORMANTA.md).

## Ce trebuie pe calculator sau pe server

- PHP 8.5 cu extensiile `pdo_mysql`, `mbstring`, `intl`, `gd` (cu AVIF și WebP), `sodium`, `fileinfo`, `zip`
- MySQL 8 sau MariaDB
- Composer 2 și Node 22+ (Node doar pentru a compila CSS și JS)

## Instalare

Se face o bază de date goală (`utf8mb4_unicode_ci`), apoi:

```bash
cp .env.example .env         # și se completează DB_*
composer setup               # pachete, cheie, baza de date cu tot conținutul, CSS și JS
```

Conținutul (servicii, cazuri, articole, pagini) vine din `database/seeders/data`. Comanda se poate rula din nou:
adaugă doar ce lipsește, nu suprascrie ce s-a schimbat din admin.

## Pornire

Pe acest calculator (PHP și MySQL proprii ale proiectului, în `.local/`):

```bash
bash scripts/serve.sh        # http://127.0.0.1:8000 și /admin
```

Oriunde altundeva:

```bash
php artisan serve            # site-ul și adminul
php artisan queue:work       # emailurile și variantele imaginilor
npm run dev                  # doar când lucrezi la CSS sau JS
```

După orice schimbare în `resources/css` sau `resources/js`: `npm run build`.

## Primul cont de administrator

```bash
php artisan admin:create
```

Nu există înregistrare publică. Autentificarea cere parola și un cod trimis pe email (codul se poate opri doar pe
calculatorul de lucru, cu `AUTH_EMAIL_CODE=false`). Roluri: administrator, editor, doar vizualizare.

## Cum este făcut

| Ce | Unde |
|---|---|
| Componentele site-ului (buton, card, formular, întrebări…) | `resources/views/components/site` |
| Paginile, compuse din componente | `resources/views/site` |
| CSS, câte un fișier pe pagină | `resources/css/site`, `resources/css/pages` |
| JS, încărcat pe bucăți, doar unde e nevoie | `resources/js/site.js`, `resources/js/site` |
| Componentele panoului de administrare | `resources/views/components` (restul dosarelor) |
| Ce se poate edita în admin (câmpuri, liste) | `app/Admin/Resources` |
| Secțiunile paginilor fixe | `config/pages.php` |
| Culorile, pictogramele și desenele dintre care se alege în admin | `app/Enums` |
| Adresele pe limbi | `config/site.php` |

| Română | English |
|---|---|
| `/ro` | `/en` |
| `/ro/servicii`, `/ro/servicii/{serviciu}` | `/en/services`, … |
| `/ro/studii-de-caz`, `/ro/studii-de-caz/{caz}` | `/en/case-studies`, … |
| `/ro/blog`, `/ro/blog/{articol}` | `/en/blog`, … |
| `/ro/contact` | `/en/contact` |

O pagină fără titlu într-o limbă nu există în acea limbă (404). Deocamdată conținutul este doar în română.

### Imagini

- **Din admin**: se încarcă orice JPG/PNG; aplicația face singură AVIF, WebP și mai multe mărimi (prin coadă).
- **Din cod** (memoji, pictograme): originalele stau în `resources/images/originals`; după ce se schimbă unul,
  `php artisan site:images`, apoi `npm run build`.

### Formularul de contact

Deschide WhatsApp cu mesajul gata scris și, în același timp, păstrează mesajul în admin → Mesaje și trimite un email.
Fără JavaScript merge la fel. Protecții: CSRF, câmp-capcană, timp minim, limită pe IP și, opțional, Cloudflare Turnstile.

## Teste

```bash
bash scripts/test.sh         # sau: php artisan test
vendor/bin/pint --test       # stilul codului
```

## Pe server

Exemplele sunt în [`docs/deploy`](docs/deploy): nginx, Supervisor (coada) și scriptul de actualizare. Plus un cron:

```
* * * * * php /var/www/booster/artisan schedule:run
```
