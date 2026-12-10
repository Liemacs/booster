# Booster.md — raport de performanță

Data: 4 decembrie 2026 · Laravel 13.45, PHP 8.5.8

✅ făcut · ⏭️ nu se aplică · ⚠️ trebuie făcut de tine

## Pe scurt (Lighthouse 12.8, simulare de telefon, înainte → după)

| Pagina | Scor | LCP (s) | CLS | Date (KB) |
|---|---|---|---|---|
| Acasă | 72 → **90** | 4,6 → **3,2** | 0 → 0 | 5385 → **662** |
| Servicii | 92 → **98** | 2,7 → **2,1** | 0,028 → **0,005** | 2865 → **183** |
| Publicitate plătită | 84 → **93** | 3,5 → **2,8** | 0,098 → **0** | 839 → **263** |
| Studii de caz | 86 → **98** | 3,6 → **2,2** | 0,022 → **0** | 775 → **243** |
| Dent Wolf | 97 → **98** | 1,9 → 2,1 | 0,085 → **0** | 275 → **149** |
| Blog | 97 → **98** | 2,4 → **2,3** | 0 → 0 | 650 → **255** |
| Articol | 97 → 97 | 2,2 → 2,3 | 0,050 → **0** | 203 → **160** |
| Contact | 85 → **96** | 2,7 → **2,5** | 0,166 → **0** | 344 → **186** |

Pe calculator toate paginile au 100 (înainte: 76 pe Acasă, 98–100 în rest). LCP este 0,5–0,6 s (înainte 0,7–1,0 s),
iar CLS-ul primei pagini a scăzut de la 0,731 la 0.

**Răspunsul la apăsare.** INP adevărat se măsoară doar la vizitatori reali. În laborator am măsurat durata de la clic
până la afișare, pe telefon cu procesorul încetinit de 4 ori: cel mult 39 ms înainte și 38 ms după (limita bună: 200 ms).
TBT pe Acasă, pe telefon: 92 → 107 ms, adică la fel, în marja unei măsurători.

**Cum am măsurat.** Aceeași mașină, aceeași unealtă, fără compresie la ambele variante. Site-ul nou a rulat ca în
producție (`APP_DEBUG=false`, `php artisan optimize`). Fiecare pagină a fost măsurată o dată: diferențele de 1–2 puncte
sau 0,1–0,2 s sunt zgomot. Pe un server cu gzip/brotli și HTTP/2 cifrele vor fi mai bune.

**Aspectul.** Capturi vechi și noi comparate pe 14 pagini, la 1440 și 390 px: înălțimi identice, 0,2–1,7 % pixeli diferiți
(imagini comprimate altfel și marginile literelor).

## 1. Frontend

| | Punct | Ce s-a făcut |
|---|---|---|
| ✅ | Skeleton, fără spinner pe tot ecranul | Galeria din hero are schelet până pornește; paginile vin gata desenate de pe server. Adminul are schelete în ferestre și căutare. |
| ✅ | AVIF + WebP, `<picture>`, width/height | Componentele `site/img` și `site/picture`, comanda `site:images`, variante automate pentru imaginile din admin. |
| ✅ | Lazy loading, mai puțin LCP | Toate imaginile de sub primul ecran; cele din primul ecran au `fetchpriority="high"`. |
| ✅ | Cod împărțit pe pagini | Un CSS pe pagină; `site.js` are 1,2 KB comprimat, restul vine cu `import()` când elementul se apropie de ecran. |
| ⏭️ | Virtualizarea listelor lungi | Nu există liste lungi: cel mult 12 articole pe pagină, iar tabelele din admin sunt pe pagini. |
| ⏭️ | Re-render inutil | Nu e React/Vue; paginile publice sunt HTML de pe server. |
| ✅ | Optimistic UI cu revenire | Formularul deschide WhatsApp și confirmă pe loc; dacă salvarea pe server eșuează, mesajul se schimbă în eroare. |
| ✅ | Scripturi terțe după încărcare | Google Analytics pornește după `load` și numai cu acord; Turnstile doar pe pagina cu formular. |
| ✅ | Fonturi locale | Poppins 400/500/600 + Caveat, `font-display: swap`, fontul principal preîncărcat. |

## 2. Cereri din browser

| | Punct | Ce s-a făcut |
|---|---|---|
| ✅ | Debounce ~300 ms la căutare | Tabelele din admin: 250 → 300 ms. Site-ul public nu are căutare. |
| ✅ | Fără cereri duble, AbortController | Formularul oprește trimiterea veche; căutarea din admin ține răspunsurile în memorie. |
| ⏭️ | Cereri independente în paralel | Site-ul public nu cere date după încărcare. Textura și pozele galeriei se încarcă în paralel. |

## 3. Server

| | Punct | Ce s-a făcut |
|---|---|---|
| ✅ | Paginare | Blogul (12 pe pagină) și toate tabelele din admin. Servicii, cazuri și clienți sunt liste scurte, editate manual. |
| ✅ | Lucru lent în coadă | Emailuri, coduri de autentificare, variante de imagini, IndexNow. |
| ✅ | Timeout și reîncercare limitată | Turnstile: 5 s, 2 încercări. IndexNow: 8 s, 2 încercări. |
| ✅ | Mai puține citiri din cache | Aceeași cheie se citește o dată pe cerere: 35 → 17 interogări pe Acasă, 28 → 9 pe Blog. |

## 4. Baza de date

| | Punct | Ce s-a făcut |
|---|---|---|
| ✅ | Fără N+1 | Relațiile vin cu `with()`; numărul interogărilor nu crește cu numărul de rânduri. Pe calculatorul de lucru Laravel dă eroare la N+1. |
| ✅ | Indexuri verificate cu EXPLAIN | 11 interogări principale: toate folosesc index, nicio citire a întregii tabele. |
| ✅ | Doar coloanele necesare | Listele publice cer coloane alese (`Portfolio`, `ArticlesController`, `SiteUrl`). |
| ⚠️ | Connection pooling | Pregătit: `DB_PERSISTENT=true` în `.env`, pe serverul tău cu PHP-FPM. |

## 5. Livrare

| | Punct | Ce s-a făcut |
|---|---|---|
| ✅ | SSR | Toate paginile publice sunt HTML complet de pe server (50–150 ms local). |
| ⚠️ | CDN | Pregătit: pui adresa în `ASSET_URL`; politica de securitate o acceptă singură. Sau pui tot domeniul în spatele Cloudflare. |
| ✅ | Cache de un an pe fișierele cu hash | Apache: `public/.htaccess`. Nginx: `docs/deploy/nginx.conf.example`. Serverul de probă al PHP nu trimite aceste antete. |

## 6. Dependențe

| | Punct | Ce s-a făcut |
|---|---|---|
| ✅ | Scos ce nu se folosește | `lenis` și `motion` (veneau din proiectul-model). |
| ✅ | Mărimea pachetelor | Public: 1,2 KB la start + 18,9 KB galeria din hero. Editorul de text (138 KB) se încarcă doar în admin, unde e nevoie. |
| ✅ | Vulnerabilități | `composer audit` și `npm audit`: zero. |

Nicio dependență nouă față de proiectul-model.

## Verificări finale

- 504 teste automate trec pe PHP 8.5.8; stilul codului (Pint) e curat.
- Încercate în browser: formularul de contact și cel scurt, planificatorul, taburile, banda de clienți, filtrele blogului, meniul de telefon, bannerul de cookie-uri, pagina 404. Fără erori JavaScript.
