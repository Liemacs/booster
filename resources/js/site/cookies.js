/* =============================================================================
 * Booster · Acordul pentru cookie-uri
 *
 * Bannerul și setările, după regulile din România (GDPR și Legea 506/2004,
 * care preia Directiva ePrivacy) și din Moldova (legea protecției datelor cu
 * caracter personal, aliniată la GDPR):
 *   - fără acord pornesc doar cookie-urile necesare;
 *   - „Accept tot" și „Refuz tot" stau pe primul ecran, la fel de vizibile;
 *   - alegerea se face pe categorii, toate oprite din start;
 *   - nu există zid de cookie-uri: site-ul merge și fără alegere;
 *   - alegerea se schimbă oricând, din „Setări cookie-uri" din footer;
 *   - acordul se păstrează 6 luni, cu data lui, apoi întrebăm din nou.
 *
 * Deocamdată e doar interfața: site-ul nu are scripturi de analiză sau de
 * marketing. Un script de felul ăsta se pune ca
 *   <script type="text/plain" data-cookie-category="analytics" src="…"></script>
 * și pornește doar după acordul pentru categoria lui. Alegerea se citește cu
 * window.boosterConsent.get() și se anunță prin evenimentul „booster:consent".
 * ========================================================================== */

const KEY = 'booster-cookie-consent';
const VERSION = 1;
const MAX_AGE = 182 * 24 * 60 * 60 * 1000;

const CATEGORIES = [
  {
    id: 'necessary',
    name: 'Necesare',
    text: 'Țin minte alegerea ta despre cookie-uri și fac site-ul să funcționeze. Nu pot fi oprite.',
    locked: true
  },
  {
    id: 'preferences',
    name: 'Preferințe',
    text: 'Țin minte setări precum limba site-ului, ca să nu le alegi la fiecare vizită.'
  },
  {
    id: 'analytics',
    name: 'Analiză',
    text: 'Ne arată, agregat, cum e folosit site-ul (de exemplu, prin Google Analytics), ca să-l facem mai bun.'
  },
  {
    id: 'marketing',
    name: 'Marketing',
    text: 'Măsoară reclamele și ne ajută să-ți arătăm reclame potrivite pe alte site-uri și rețele (de exemplu, Meta și Google Ads).'
  }
];

const OPTIONAL = CATEGORIES.filter(category => !category.locked).map(category => category.id);
const CLOSE_ICON = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

const html = markup => {
  const template = document.createElement('template');
  template.innerHTML = markup.trim();
  return template.content.firstElementChild;
};

// Alegerea salvată, dacă e din versiunea curentă și mai nouă de 6 luni
function read() {
  try {
    const saved = JSON.parse(localStorage.getItem(KEY) ?? 'null');
    if (!saved || saved.version !== VERSION) return null;
    if (!(Date.now() - Date.parse(saved.date) < MAX_AGE)) return null;
    return saved;
  } catch {
    return null;
  }
}

// Scripturile blocate până la acord pornesc când categoria lor e acceptată.
const started = new Set();

function apply(consent) {
  document.querySelectorAll('script[type="text/plain"][data-cookie-category]').forEach(blocked => {
    const category = blocked.dataset.cookieCategory;
    if (!consent[category]) return;
    const script = document.createElement('script');
    [...blocked.attributes].forEach(({ name, value }) => {
      if (name !== 'type' && name !== 'data-cookie-category') script.setAttribute(name, value);
    });
    script.text = blocked.text;
    blocked.replaceWith(script);
    started.add(category);
  });
}

function save(choices) {
  const consent = { version: VERSION, date: new Date().toISOString(), necessary: true };
  OPTIONAL.forEach(id => {
    consent[id] = Boolean(choices[id]);
  });
  try {
    localStorage.setItem(KEY, JSON.stringify(consent));
  } catch {
    // Fără localStorage alegerea ține doar până la reîncărcare.
  }
  // Un script deja pornit nu se poate opri din pagină: la retragerea
  // acordului pentru categoria lui, pagina se reîncarcă fără el.
  if ([...started].some(id => !consent[id])) {
    window.location.reload();
    return consent;
  }
  apply(consent);
  document.dispatchEvent(new CustomEvent('booster:consent', { detail: consent }));
  return consent;
}

const banner = html(`
<section class="cookie-banner" aria-labelledby="cookie-banner-title" hidden>
    <p class="cookie-banner__title" id="cookie-banner-title">Folosim cookie-uri 🍪</p>
    <p class="cookie-banner__text">Cele necesare fac site-ul să funcționeze. Pe cele de preferințe, analiză și marketing le folosim doar dacă ești de acord. Poți schimba alegerea oricând, din „Setări cookie-uri”, jos în pagină.</p>
    <div class="cookie-banner__actions">
        <button class="cookie-btn" type="button" data-cookie-reject>Refuz tot</button>
        <button class="cookie-btn" type="button" data-cookie-accept>Accept tot</button>
    </div>
    <button class="cookie-link" type="button" data-cookie-settings>Aleg ce accept</button>
</section>`);

const categories = CATEGORIES.map(({ id, name, text, locked }) => `
        <li class="cookie-category">
            <div>
                <p class="cookie-category__name" id="cookie-${id}-name">${name}${locked ? ' <span class="cookie-category__always">mereu active</span>' : ''}</p>
                <p class="cookie-category__text" id="cookie-${id}-text">${text}</p>
            </div>
            <input class="cookie-switch" type="checkbox" role="switch" name="${id}" aria-labelledby="cookie-${id}-name" aria-describedby="cookie-${id}-text"${locked ? ' checked disabled' : ''}>
        </li>`).join('');

const dialog = html(`
<dialog class="cookie-dialog" aria-labelledby="cookie-dialog-title">
    <form class="cookie-dialog__inner" method="dialog">
        <div class="cookie-dialog__head">
            <h2 class="cookie-dialog__title" id="cookie-dialog-title">Setări cookie-uri</h2>
            <button class="cookie-dialog__close" type="button" data-cookie-close aria-label="Închide">${CLOSE_ICON}</button>
        </div>
        <p class="cookie-dialog__intro">Alege ce cookie-uri accepți. Cele necesare nu pot fi oprite: fără ele site-ul nu funcționează. Celelalte pornesc doar cu acordul tău și le poți opri oricând.</p>
        <ul class="cookie-dialog__list">${categories}
        </ul>
        <p class="cookie-dialog__legal">Operatorul datelor: Global Win Hub S.R.L. (Booster.md), Chișinău. Pentru întrebări despre datele tale scrie la <a href="mailto:boostermd.md@gmail.com">boostermd.md@gmail.com</a>. Alegerea se păstrează 6 luni, apoi te întrebăm din nou.</p>
        <div class="cookie-dialog__actions">
            <button class="cookie-btn" type="button" data-cookie-reject>Refuz tot</button>
            <button class="cookie-btn" type="button" data-cookie-accept>Accept tot</button>
            <button class="cookie-btn cookie-btn--save" type="button" data-cookie-save>Salvez alegerea</button>
        </div>
    </form>
</dialog>`);

const switches = () => [...dialog.querySelectorAll('.cookie-switch:not(:disabled)')];

function showBanner(show) {
  banner.hidden = !show;
  document.documentElement.classList.toggle('has-cookie-banner', show);
}

function finish(choices) {
  save(choices);
  showBanner(false);
  if (dialog.open) dialog.close();
}

function openSettings() {
  const consent = read() ?? {};
  switches().forEach(input => {
    input.checked = Boolean(consent[input.name]);
  });
  if (!dialog.open) dialog.showModal();
}

document.body.prepend(banner);
document.body.append(dialog);

// Linkul permanent din footer, ca acordul să se poată schimba oricând
document.querySelectorAll('.site-footer__legal').forEach(row => {
  row.prepend(html('<button class="site-footer__cookies" type="button" data-cookie-settings>Setări cookie-uri</button>'));
});

document.addEventListener('click', event => {
  const target = event.target.closest('[data-cookie-accept], [data-cookie-reject], [data-cookie-save], [data-cookie-settings], [data-cookie-close]');
  if (!target) return;
  if (target.matches('[data-cookie-accept]')) {
    finish(Object.fromEntries(OPTIONAL.map(id => [id, true])));
  } else if (target.matches('[data-cookie-reject]')) {
    finish({});
  } else if (target.matches('[data-cookie-save]')) {
    finish(Object.fromEntries(switches().map(input => [input.name, input.checked])));
  } else if (target.matches('[data-cookie-settings]')) {
    openSettings();
  } else {
    dialog.close();
  }
});

// Clic pe fundalul din jurul dialogului îl închide, fără să salveze.
dialog.addEventListener('click', event => {
  if (event.target === dialog) dialog.close();
});

const consent = read();
if (consent) apply(consent);
else showBanner(true);

window.boosterConsent = { get: read, open: openSettings };
