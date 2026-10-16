# Booster

Proiect nou, pornit din primele variante ale paginii principale FOXCO Bloggers:
pagini statice HTML + CSS, fără JavaScript și fără pas de construire.

```
index.html       varianta 1 — design întunecat, chatul FOXCO AI lângă titlu
index-v4.html    varianta 4 — limbajul thecirqle.com
index-v5.html    varianta 5 — macheta Figma „Homepage [Dark]”

assets/css/      stilurile variantelor (v1 la rădăcină, v2–v5 în subdosare)
css/             copia mai veche a stilurilor v1–v4
assets/img/v5/   logo, avatarul clientului, avatarul FOXCO AI
```

## Rulare locală

```bash
python3 -m http.server 8090
```

Apoi http://localhost:8090 — varianta 1; `/index-v4.html` și `/index-v5.html`
pentru celelalte.

## De unde vine

Fișierele sunt cele din `docs/` ale repo-ului FoxCo, la commitul de dinaintea
lui `8e4510f` („Prototipurile statice ale landingului ies din docs/”, D-402,
12 octombrie 2026), aduse neschimbate. Textele și sigla sunt încă ale FOXCO
Bloggers; brandul Booster urmează.

Designul deschis, portocaliu, cu cartelele memoji („Campanii cu creatori, de la
brief la Rezultat”) nu există ca pagină construită: e o machetă, nu e printre
aceste fișiere.
