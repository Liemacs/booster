/*
 * Site-ul public Booster.md — pornirea.
 *
 * Aici stă doar ce are nevoie orice pagină (meniul, limba, acordul pentru cookie-uri). Restul se încarcă
 * singur, pe bucăți, când pagina are elementul respectiv; piesele grele (galeria WebGL, cuvântul animat)
 * pornesc după prima afișare, iar cele de mai jos abia când se apropie de ecran.
 */
import { initLangMenu } from './site/lang-menu.js';
import { initSiteMenu } from './site/site-menu.js';

document.documentElement.classList.add('js');

const each = (selector, start) => document.querySelectorAll(selector).forEach(start);

each('[data-lang-menu]', initLangMenu);
each('.site-header', initSiteMenu);

// Butonul din colțul din dreapta jos deschide formularul scurt într-o fereastră (formularul pornește
// singur, prin contact.js, când devine vizibil). Fără JavaScript, linkul duce la pagina de contact.
const contactDialog = document.querySelector('[data-contact-dialog]');
if (contactDialog?.showModal) {
  // Se închide la un clic pe fundal, dar nu și când selectarea textului începută în fereastră se termină afară.
  let pressedBackdrop = false;
  contactDialog.addEventListener('pointerdown', event => {
    pressedBackdrop = event.target === contactDialog;
  });
  // Scriptul formularului pornește odată cu fereastra, nu abia când îl observă `near`. O trimitere făcută
  // înainte să fie gata îl așteaptă, în loc să plece ca formular obișnuit (cu pagina reîncărcată).
  const dialogForm = contactDialog.querySelector('[data-contact-form]');
  const formReady = () => import('./site/contact.js').then(module => module.initContactForm(dialogForm));
  contactDialog.addEventListener('submit', event => {
    if (event.target !== dialogForm || dialogForm.dataset.ready === 'true') return;
    event.preventDefault();
    formReady().then(() => dialogForm.requestSubmit()).catch(error => console.error(error));
  });

  // Mesajul a plecat: în locul formularului, confirmarea mare, cu prenumele celui care a scris.
  const done = contactDialog.querySelector('[data-contact-done]');
  contactDialog.addEventListener('contact:sent', event => {
    if (!done) return;
    event.preventDefault();
    const first = (event.detail?.name ?? '').split(/\s+/)[0].slice(0, 30);
    const title = done.querySelector('[data-contact-done-title]');
    title.textContent = first ? done.dataset.title.replace(':name', first) : done.dataset.titlePlain;
    contactDialog.dataset.state = 'done';
    contactDialog.scrollTop = 0;
    title.focus();
  });
  // La următoarea deschidere, formularul e din nou gol.
  contactDialog.addEventListener('close', () => {
    delete contactDialog.dataset.state;
  });

  document.addEventListener('click', event => {
    if (event.target.closest('[data-contact-open]')) {
      event.preventDefault();
      if (!contactDialog.open) contactDialog.showModal();
      if (dialogForm) formReady().catch(error => console.error(error));
    } else if (event.target.closest('[data-contact-close]') || (pressedBackdrop && event.target === contactDialog)) {
      contactDialog.close();
    }
  });
}

/** Rulează după prima afișare, când browserul e liber. */
const idle = callback => ('requestIdleCallback' in window ? requestIdleCallback(callback, { timeout: 1200 }) : setTimeout(callback, 200));

/** Rulează o singură dată, când elementul e aproape de ecran. */
const near = (element, callback, margin = '600px') => {
  // Un element ascuns nu are loc pe ecran: pornește direct.
  if (element.hidden || !('IntersectionObserver' in window)) return callback(element);
  const observer = new IntersectionObserver(entries => {
    if (!entries.some(entry => entry.isIntersecting)) return;
    observer.disconnect();
    callback(element);
  }, { rootMargin: margin });
  observer.observe(element);
};

/** O piesă care nu pornește nu oprește pagina. */
const load = (importer, start) => element => importer().then(module => start(module, element)).catch(error => console.error(error));

// Primul ecran al paginii principale
each('[data-hero]', hero => idle(() => load(() => import('./site/hero.js'), (module, element) => module.initHero(element))(hero)));

// Mai jos pe pagini: când se apropie
const features = {
  '.clients__viewport': [() => import('./site/clients-marquee.js'), (module, element) => module.initClientsMarquee(element)],
  '[data-bounce-cards]': [() => import('./site/service-cards.js'), (module, element) => module.initServiceCards(element)],
  '.system__stage': [() => import('./site/system-stage.js'), (module, element) => module.initSystemStage(element)],
  '#proces': [() => import('./site/step-slider.js'), (module, element) => module.initStepSlider(element)],
  '[data-planner]': [() => import('./site/planner.js'), (module, element) => module.initPlanner(element)],
  '[data-dashboard]': [() => import('./site/dashboard-tabs.js'), (module, element) => module.initDashboardTabs(element)],
  '[data-contact-form]': [() => import('./site/contact.js'), (module, element) => module.initContactForm(element)],
  '[data-blog-filters]': [() => import('./site/blog.js'), (module, element) => module.initBlogFilters(element)]
};

for (const [selector, [importer, start]] of Object.entries(features)) {
  each(selector, element => near(element, load(importer, start)));
}

if (document.querySelector('[data-reveal]')) import('./site/reveal.js').then(module => module.initReveal());

// Acordul pentru cookie-uri și, după el, analiza: după încărcarea paginii.
const afterLoad = callback => (document.readyState === 'complete' ? idle(callback) : addEventListener('load', () => idle(callback), { once: true }));

afterLoad(() => import('./site/cookies.js').then(() => import('./site/analytics.js')));
