# Booster

Pagina principală Booster.md: HTML, CSS și JavaScript în module ES, fără pas
de construire și fără dependențe.

- **Designul** vine din macheta Figma „Casa Nobila", pagina Homepage (648-46).
- **Conținutul și ordinea secțiunilor** vin din site-ul clientului
  (Booster.md, pagina „Acasă"). Secțiunile din Figma pe care clientul nu le
  are (brieful pe categorii, linia de timp pentru creatori) nu sunt în pagină;
  cele pe care Figma nu le are (banda de clienți, planificatorul) sunt făcute
  în stilul machetei.

```
index.html        pagina principală
cazuri.html       Studii de caz
caz-*.html        câte o pagină pe caz: Dent Wolf, Eurocons, Bona Nanny, Hey Roger Smith
servicii.html     Servicii: cele cinci soluții, pe scurt, cu link la pagina fiecăreia
serviciu-*.html   câte o pagină pe serviciu: publicitate, website, crm, seo, raportare
blog.html         Blog: filtrele pe subiecte, articolul recomandat și cele șase articole
articol-*.html    paginile de articol; deocamdată articolul recomandat
contact.html      Contact: cum decurge, contactele directe și formularul spre WhatsApp
404.html          pagina pentru adresele care nu există (căi de la rădăcina site-ului)
serve.py          serverul local, fără cache; adresele care nu există primesc 404.html
assets/css/       tokens, base, components, sections (+ cazuri.css, caz.css, servicii.css, serviciu.css, blog.css, contact.css, 404.css)
assets/js/
  main.js             pornește piesele de mai jos
  cazuri.js           paginile de cazuri, de servicii și blogul: limba, meniul și apariția la derulare
  blog.js             blogul: filtrele pe subiecte
  contact.js          formularele de contact și de pe paginile de serviciu, trimise pe WhatsApp
  cookies.js          bannerul și setările pentru cookie-uri, pe toate paginile
  circular-gallery.js cardurile din hero (ReactBits Circular Gallery, fără React)
  creator-cards.js    desenează cardurile din hero din straturile machetei
  tech-text.js        „Clienți" din titlu (ReactBits Tech Text, fără React)
  bounce-cards.js     cardurile cu servicii (ReactBits Bounce Cards, fără React)
  step-slider.js      pista celor cinci pași
  planner.js          planificatorul (regulile din pagina clientului)
  dashboard-tabs.js   taburile „Tot marketingul tău"
  clients-marquee.js  banda de clienți: curge singură și se poate trage
  system-stage.js     scena din „Sistemul": apariția la derulare și paralaxa
  site-menu.js        meniul burger din antet, sub 1200 px
assets/img/       sigla, gradientul machetei (fără zgomot), memoji, iconițe, decor
```

## Secțiuni

| # | Secțiune (client) | Design (Figma) |
|---|---|---|
| 1 | Hero „Construim sisteme care aduc Clienți." | 648:1217 — galeria circulară cu studiile de caz |
| 2 | „Afaceri care ne-au ales" | — bandă cu logo-urile clienților (`assets/img/clients/`), în culori; se poate trage |
| 3 | Servicii: cele cinci soluții din pagina de servicii | 648:192 — cardurile în evantai |
| 4 | Procesul în 5 pași | 648:417 — pista de carduri |
| 5 | Cifre: 25+ clienți, 1 echipă, 100% | 648:145 — cardurile în trepte |
| 6 | Planificatorul | 648:390 — antetul cu întrebări; formularul în stilul machetei |
| 7 | „Nu mai cauți trei furnizori." (ascunsă: comentată în `index.html`) | 648:321 — fotografia cu carduri și stickere |
| 8 | „Tot marketingul tău, într-un singur loc." | 648:830 — taburi și trei carduri |
| 9 | „Regulile sunt clare înainte să începem." | 648:924 |
| 10 | Studii de caz | 648:959 |
| 11 | Întrebări frecvente | 648:1114 |
| 12 | „Ce vrei să obții în următoarele 90 de zile?" | 648:1159 |
| — | Footer | 648:1173 |

Pe pagina principală, locurile lăsate goale de client au valori realiste,
care trebuie confirmate cu el înainte de publicare: „25+" clienți, „primele
1–2 săptămâni după lansare" în FAQ. Sub cardurile Eurocons și Bona Nanny stă
ce s-a făcut (din paginile lor de caz), nu o cifră inventată. Rezultatele și
citatele de pe paginile de caz: cifrele lipsă au valori orientative, puse la
cererea echipei până vin cele reale (Eurocons 34 cereri calificate / lună,
Bona Nanny 86 leaduri din Meta Ads, Hey Roger Smith 27 aplicații noi de la
transportatori / lună, Dent Wolf în septembrie $910 · 540 click-uri · CPC
$1.69). Sunt marcate cu un comentariu în HTML și trebuie confirmate cu
clienții înainte de lansare. În panoul „Tot marketingul tău" costul per cerere
e cel real din cazul Dent Wolf (~$39, iulie 2026). Citatele rămân între
paranteze drepte. Banda de clienți are
doar logo-urile celor patru clienți cu studiu de caz; un client nou intră
acolo cu logo-ul lui.

**Studii de caz** (`cazuri.html`) e pagina de cazuri FOXCO
(foxco.justit.md/cazuri, tema deschisă) cu textele paginii „Studii de caz" a
clientului: titlul și lead-ul, Dent Wolf pe toată lățimea (singurul caz cu
cifre publicate, cu trei cifre și „Citește cazul"), apoi cazurile pe
industrii, câte trei carduri pătrate pe rând (pe telefon, șine care se
derulează), și jos chenarul punctat de pe pagina principală, cu textele
clientului (componenta `.cta`). Cardurile mici au doar clientul, titlul
și canalele; imaginea fiecăruia e o fotografie din hero-ul site-ului
clientului, fără textul site-ului (`assets/img/cases/*-photo.webp`, decupaje
pătrate de 1000 px), iar pe cardul mare e captura întreagă. Aceleași
fotografii stau și în „Alte studii de caz" de pe paginile de caz. Pe pagină sunt
doar cazurile reale — Dent Wolf, Eurocons, Bona Nanny și Hey Roger Smith —,
fiecare cu pagina lui de caz; Ora Curățeniei și AutoMotors au fost scoase.

**Paginile de caz** (`caz-*.html`) au structura paginilor de caz FOXCO și
secțiunile paginii de caz Dent Wolf a clientului: cifrele, hero-ul site-ului
clientului, contextul, ce am făcut, ce spune clientul, iar la Dent Wolf și
cifrele lunare și pașii următori; jos, celelalte cazuri și chenarul CTA.
„Ce spune clientul" e cardul cu testimonial din macheta FoxCo (nodul
117:2902): în locul fotografiei stă arta portocalie a cazului, cu memoji-ul
lui, iar clientul și citatul sunt pe panoul de sticlă din dreapta; butonul
„play" din machetă lipsește, pentru că nu avem video. Dent Wolf are textele
și cifrele clientului. Pentru
Eurocons, Bona Nanny și Hey Roger Smith, clientul are doar titlul, rezultatul
principal și canalele; restul e scris din ce spun site-urile lor, iar ce
trebuie confirmat cu clientul stă între paranteze drepte, ca în restul
site-ului (citatele, rezultatele [X], situația de pornire). Capturile
hero-urilor (`assets/img/cases/*-hero.webp`, la rezoluție dublă) sunt făcute
pe 19 octombrie 2026. Meniul, „Toate cazurile" de pe
pagina principală și footerul duc aici.

**Pagina de servicii** (`servicii.html`) are textele paginii „Servicii" a
clientului:
- sus, antetul paginii de cazuri, cu butoanele de audit și de cazuri;
- un cuprins cu plăcuțe colorate, care duc la paginile serviciilor;
- câte un card mare pe soluție, cu titlul, problemele („Sună cunoscut?") și
  butonul „Vezi serviciul". Pașii și ce facem concret s-au mutat pe pagina
  serviciului;
- „Cum se leagă", cu cei patru pași de la trafic la creștere;
- chenarul punctat de la final.

Designul e al site-ului: culorile și iconițele 3D ale cardurilor de servicii
de pe pagina principală, panoul alb cu ✕ al cardului „Audit" din proces și
cardul portocaliu din „Tot marketingul tău". La publicitate, CRM și raportare,
al doilea buton duce la cazul Dent Wolf; la website și SEO, la toate cazurile.

**Paginile de serviciu** (`serviciu-publicitate.html`, `-website`, `-crm`,
`-seo`, `-raportare`) au ordinea secțiunilor din pagina
krot.in.ua/google-ads-management și designul site-ului (`serviciu.css`):
1. antetul cu calea, titlul, două avantaje și o ilustrație în culoarea
   serviciului (panoul de sticlă, stickerele, iconița 3D);
2. „Cum funcționează", cu cele șase lucruri pe care le facem concret;
3. canalele sau formatele, plus cardul portocaliu spre planificator;
4. „Sună cunoscut? Uite ce facem.": problema sus, soluția jos;
5. cei patru pași, cu termenele clientului;
6. „E simplu să lucrezi cu noi", din regulile și cifrele paginii principale;
7. formularul scurt, care continuă în WhatsApp (`contact.js`), cu serviciul
   trecut în mesaj;
8. logo-urile clienților și trei studii de caz;
9. întrebările frecvente și celelalte patru servicii.

Titlurile, lead-urile, canalele, problemele, cele șase lucruri, termenele și
primele trei întrebări sunt din paginile de soluție ale clientului. Al doilea
rând de la fiecare lucru, descrierile canalelor, soluțiile la probleme și
listele de la pași sunt scrise după ele și trebuie aprobate de client. De
confirmat sunt și două termene din FAQ, pe care clientul le-a lăsat goale:
„primele 1–2 săptămâni" (publicitate, ca pe pagina principală) și „2–4
săptămâni" (website, suma pașilor). Recenziile din pagina de referință
lipsesc: nu avem încă recenzii reale. Cardurile de pe pagina principală,
cuprinsul din `servicii.html` și linkurile din footer duc la aceste pagini.

**Blogul** (`blog.html`) are textele paginii „Blog" a clientului: titlul,
filtrele pe subiecte, articolul recomandat și cele șase articole. Abonarea
lunară din pagina clientului nu e pusă. Designul e al site-ului:
- antetul paginii de cazuri;
- filtrele sunt opțiunile din planificator și apar doar cu JavaScript;
- cardurile au rama albă a cardurilor de caz de pe pagina principală, cu o
  fotografie pe tot cadrul și eticheta în culorile serviciilor;
- articolul recomandat are fotografia mare și eticheta portocalie;
- jos, chenarul punctat.

Fotografiile sunt de pe Unsplash (licența Unsplash) și se încarcă direct de
pe images.unsplash.com; înainte de publicare pot fi descărcate local.
Doar articolul recomandat are deocamdată pagina lui, așa că celelalte carduri
nu sunt linkuri. Datele, scrise direct,
sunt orientative (miercurea, din 2 septembrie până pe 14 octombrie 2026) și se
schimbă cu cele reale. Meniul „Blog" și linkul din footer duc aici.

**Pagina de articol** (`articol-click-uri-fara-apeluri.html`) e șablonul
articolelor, cu articolul recomandat:
- sus, „Toate articolele” și subiectul, ca bara de pe paginile de caz;
- eticheta, titlul și rezumatul, centrate, apoi fotografia mare;
- textul, cu cuprinsul alături, care rămâne pe ecran cât se citește;
- exemplul din proiecte (Dent Wolf, cu cifrele de pe pagina cazului) și
  verificarea în cinci minute, în chenarul punctat;
- „Mai multe din blog”, cu cardurile blogului, și chenarul punctat de final.

Clientul are pentru acest articol doar titlul și rezumatul. Textul e scris
pe cele cinci verificări din rezumat și pe sfaturile din paginile de soluție
ale clientului, deci trebuie citit și aprobat de client înainte de publicare.

**Pagina de contact** (`contact.html`) e construită din piesele site-ului,
aerisită, cu textele din pagina „Contact" a clientului:
- antetul centrat, ca pe celelalte pagini, cu butoanele WhatsApp și
  formular și cu stickere albe (doar pe ecranele late);
- cele trei canale pe carduri mari: WhatsApp pe cardul portocaliu, cu
  memoji-ul care face cu mâna, telefonul și emailul pe crem. Sub 1280 px
  WhatsApp ia tot rândul, ca adresa de email să încapă pe un rând;
- formularul pe un card alb, cu opțiunile din planificator, și alături pașii
  („Pasul 1/2/3", scris de mână ca la proces) pe o linie punctată;
- patru întrebări din FAQ-ul paginii principale.

Formularul continuă în WhatsApp, ca planul din planificator. Mesajul se
compune doar din câmpurile completate; numele, telefonul, „Pe scurt, de ce
ai nevoie?" și bifa de acord pentru folosirea datelor sunt obligatorii.
Telefonul primește doar cifre, spații, paranteze, cratime și un „+” la
început: literele dispar pe loc, și la scris, și la lipire. Față de pagina
clientului, formularul e mai
scurt (fără companie și fără „Când vrei să începi?"), iar Telegramul nu e
pus: nu avem încă adresa lui. Meniul „Contacte" și linkul din footer duc
aici, iar butonul din antet coboară la formular.

Pagina „Cum lucrăm" a clientului nu e încă făcută: linkul din footer duce la
secțiunea cu procesul de pe pagina principală.

## Rulare locală

```bash
python3 serve.py
```

Apoi http://localhost:8090. Modulele ES nu pornesc din `file://`, deci pagina
trebuie servită. `serve.py` e `http.server` cu `Cache-Control: no-store`: cu
serverul simplu, browserul păstra CSS-ul vechi după modificări. Pe lângă asta,
legăturile spre CSS și JS poartă `?v=N` — la o modificare se crește `N` în
`index.html`, `cazuri.html`, `caz-*.html`, `servicii.html`, `serviciu-*.html`, `blog.html`, `articol-*.html`, `contact.html`, `404.html` și în importurile din
`assets/js/main.js` și `cazuri.js`. Sigla îl poartă și ea, pentru că a fost înlocuită sub același nume.

**Pagina 404.** `serve.py` trimite `404.html` (cu statusul 404) pentru orice
adresă care nu există. La publicare, GitHub Pages, Netlify, Vercel și
Cloudflare Pages folosesc singure `404.html` din rădăcină; pe Apache trebuie
`ErrorDocument 404 /404.html` în `.htaccess`. Toate căile din pagină pornesc
de la rădăcină (`/assets/...`), ca ea să arate la fel la orice adresă greșită;
dacă site-ul ajunge într-un subfolder, căile trebuie prefixate cu el.

## Note

- **Cookie-uri** (`cookies.js`, stilurile la finalul `components.css`) —
  deocamdată doar interfața, după regulile din România (GDPR și Legea
  506/2004, care preia Directiva ePrivacy) și din Moldova (legea protecției
  datelor, aliniată la GDPR):
  - la prima vizită apare bannerul din colțul de jos; până la o alegere
    pornesc doar cookie-urile necesare, iar site-ul merge și fără alegere;
  - „Refuz tot" și „Accept tot" stau pe primul ecran și au același buton;
    „Aleg ce accept" deschide setările pe categorii (necesare, preferințe,
    analiză, marketing), cu cele opționale oprite din start;
  - setările spun cine e operatorul (Global Win Hub S.R.L.) și unde se scrie
    pentru date; alegerea se păstrează 6 luni, cu data ei, apoi întrebăm din
    nou;
  - „Setări cookie-uri" din footer (pus de script pe toate paginile)
    redeschide setările oricând.

  Alegerea stă în `localStorage` (`booster-cookie-consent`). Un script de
  analiză sau de marketing se adaugă blocat, ca
  `<script type="text/plain" data-cookie-category="analytics" src="…">`, și
  pornește doar după acord; la retragerea acordului pagina se reîncarcă fără
  el. Înainte de lansare mai trebuie: lista reală a cookie-urilor (nume,
  furnizor, durată) în setări, o pagină de politică de cookie-uri și
  confidențialitate, legată din banner și din footer, și o verificare
  juridică.
- **Hero** — gradientul din machetă, static. Cardurile sunt Circular Gallery:
  se trag cu mouse-ul sau degetul, se derulează la nesfârșit, se deschid la
  clic și merg din săgeți. Rotița verticală derulează pagina; galeria răspunde
  doar la derularea orizontală. Cardurile sunt studiile de caz cu pagină
  (Dent Wolf, Eurocons, Bona Nanny, Hey Roger Smith): captura hero-ului
  site-ului pe tot cardul, canalele în pastilă, clientul și industria jos.
  Capturile (`assets/img/cases/*-card.webp`) sunt decupaje pătrate de
  1024 px din capturile de 2880 × 1800 ale paginilor de caz; aceleași imagini
  stau, fără text peste ele, pe cardurile din „Proiecte reale, cifre reale.”.
  Se schimbă în `index.html`, în lista `data-creators`.
- **„Clienți" din titlu** e Tech Text, ca în demo-ul ReactBits (presetul
  Vector), fără pătrățelele care zboară în jurul literei: un cadru trece singur
  de la o literă la alta, litera din cadru devine contur punctat, literele se
  trag cu mouse-ul oriunde pe ecran și sar la clic. Cuvântul rămâne text real
  în pagină; canvasul îl desenează exact peste el.
- **Logo-urile din titlu:** la hover, literele care seamănă cu o rețea
  socială devin logo-ul ei: C → Telegram, o → Instagram, e → Facebook,
  a → Threads, d → TikTok. În textul obișnuit se ocupă CSS-ul (`.logo-swap`
  din `index.html`), iar în „Clienți" Tech Text, prin opțiunea `swaps` din
  `main.js` (C și e), cu numele rețelei în eticheta cadrului. Logo-urile sunt
  cele de pe site-ul FOXCO, în `assets/img/social/`.
- **Serviciile** de pe pagina principală sunt cele cinci soluții din pagina
  de servicii a clientului, pe cardurile din Figma; detaliile lor sunt în
  `servicii.html`. Ordinea urmează iconițele machetei: megafon → reclame, grafic →
  website, lupă → SEO, calendar → raportare, ceas → CRM. Cardurile apar cu
  săritură când secțiunea intră în ecran, iar la hover cel de sub cursor se
  îndreaptă și le împinge pe celelalte (Bounce Cards). Sub 900 px stau pe un
  rând care se derulează.
- **Planificatorul** trimite planul generat direct în mesajul de WhatsApp
  (+373 68 383 902). În antet, câte trei întrebări de fiecare parte a
  titlului stau pe arcul din Figma; „Ce canale? 📱” și „În ce limbă? 💬” țin
  locul lui „Ce platforme?” și „Ce format?” din machetă. Apar de la 1280 px.
- Imaginile de sub hero se încarcă leneș; fotografia și obiectele 3D sunt
  PNG-urile exportate din Figma, deci merită comprimate înainte de publicare.
