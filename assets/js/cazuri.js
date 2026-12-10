/* =============================================================================
 * Booster · Studii de caz
 *
 * Selectorul de limbă și meniul burger din antet, apoi apariția la derulare,
 * ca pe pagina de cazuri FOXCO: elementele urcă 18 px și cresc de la 98,5 %
 * când intră în ecran. Fără JavaScript, totul e vizibil de la început.
 * ========================================================================== */

import { initLangMenu } from './lang-menu.js?v=69';
import { initSiteMenu } from './site-menu.js?v=69';
import './cookies.js?v=69';

const langMenu = document.querySelector('[data-lang-menu]');
if (langMenu) initLangMenu(langMenu);

const siteHeader = document.querySelector('.site-header');
if (siteHeader) initSiteMenu(siteHeader);

const reveals = document.querySelectorAll('[data-reveal]');
if (reveals.length && 'IntersectionObserver' in window) {
  document.documentElement.classList.add('js-reveal');
  const observer = new IntersectionObserver(
    entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-revealed');
        observer.unobserve(entry.target);
      });
    },
    { threshold: 0.15, rootMargin: '0px 0px -40px 0px' }
  );
  reveals.forEach(el => observer.observe(el));
}
