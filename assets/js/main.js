/* =============================================================================
 * Booster · pagina principală
 *
 * Galeria din hero (Circular Gallery, ReactBits), cuvântul animat din titlu
 * (Tech Text, ReactBits), banda de clienți, scena din „Sistemul", pista
 * pașilor, planificatorul, cardurile cu servicii (Bounce Cards, ReactBits) și
 * taburile. Fiecare piesă pornește doar dacă își găsește secțiunea.
 * ========================================================================== */

import { createCircularGallery } from './circular-gallery.js?v=61';
import { composeCreatorCards } from './creator-cards.js?v=61';
import { createTechText } from './tech-text.js?v=61';
import { initLogoSwap } from './logo-swap.js?v=61';
import { initStepSlider } from './step-slider.js?v=61';
import { initPlanner } from './planner.js?v=61';
import { createBounceCards } from './bounce-cards.js?v=61';
import { initDashboardTabs } from './dashboard-tabs.js?v=61';
import { initLangMenu } from './lang-menu.js?v=61';
import { initSiteMenu } from './site-menu.js?v=61';
import { initSystemStage } from './system-stage.js?v=61';
import { initClientsMarquee } from './clients-marquee.js?v=61';
import './cookies.js?v=61';

const asset = path => new URL(`../img/${path}`, import.meta.url).href;

// Macheta, la 1920 px: carduri de 350 px la 430 px una de alta, centrul la 41 %
// din înălțimea galeriei (518 px), iar cele de pe margini coboară cu ~150 px.
const GALLERY = {
  bend: 6,
  itemSize: 1.125,
  itemAspect: 1,
  gap: 0.23,
  borderRadius: 30 / 350,
  anchor: 0.085,
  fadeEdges: 0,
  shadow: 0,
  showTitles: false,
  wheel: 'horizontal',
  font: '400 18px Poppins',
  labels: {
    region: 'Studii de caz',
    roledescription: 'carusel',
    close: 'Închide',
    item: 'Card',
    position: (index, count) => `${index} din ${count}`,
    opened: text => `${text}, deschis`
  }
};

// Textura are cât cel mai mare card de pe ecran (cel deschis la clic), la
// densitatea ecranului. Memoji-urile sursă au 421 px: peste 1024 nu câștigăm.
function textureSize(host) {
  const height = host.clientHeight || 520;
  const width = host.clientWidth || window.innerWidth;
  const card = 0.6 * height * GALLERY.itemSize;
  const opened = height - 2 * Math.max(20, Math.min(width, height) * 0.06);
  const ratio = Math.min(window.devicePixelRatio || 1, 2);
  return Math.min(1024, Math.max(384, Math.ceil((Math.max(card, opened) * ratio) / 64) * 64));
}

// Fără WebGL2: aceleași carduri, nemișcate, în ordinea de pe arc; cele cu
// pagină de caz devin linkuri.
function staticGallery(host, items) {
  host.classList.add('circular-gallery--static');
  const count = items.length;
  const half = Math.floor(count / 2);
  for (let slot = -half; slot < count - half; slot++) {
    const item = items[((slot % count) + count) % count];
    let card = item.image;
    if (item.href) {
      const link = document.createElement('a');
      link.href = item.href;
      link.setAttribute('aria-label', item.text);
      card.setAttribute('aria-hidden', 'true');
      link.append(card);
      card = link;
    } else {
      card.setAttribute('role', 'img');
      card.setAttribute('aria-label', item.text);
    }
    card.style.transform = `translateY(${slot * slot * 18}px) rotate(${slot * 9}deg)`;
    host.append(card);
  }
}

async function initGallery(hero) {
  const host = hero.querySelector('[data-creator-gallery]');
  const source = host?.querySelector('[data-creators]');
  if (!host || !source) return;
  const creators = [...source.children].map(item => ({
    label: item.dataset.label,
    title: item.dataset.title,
    name: item.textContent.trim(),
    memoji: item.dataset.memoji,
    shot: item.dataset.shot,
    href: item.dataset.href,
    tilt: Number(item.dataset.tilt) || 0
  }));
  const cards = await composeCreatorCards(creators, {
    size: textureSize(host),
    texture: asset('card-texture.png'),
    noise: asset('noise-dark.png'),
    dot: asset('dot-online.svg')
  });
  // Cititoarele de ecran aud clientul și titlul cazului; clicul pe card
  // deschide pagina cazului.
  const items = cards.map((card, index) => {
    const { name, title, label, href } = creators[index];
    return { ...card, href, text: title ? `${name} — ${title}` : `${name}, ${label}` };
  });
  source.remove();
  if (!createCircularGallery(host, { ...GALLERY, items })) staticGallery(host, items);
}

const hero = document.querySelector('[data-hero]');
if (hero) {
  initGallery(hero).catch(error => console.error('Galeria din hero nu a pornit:', error));
}

// Literele din titlu care seamănă cu o rețea devin la hover logo-ul ei
// (span.logo-swap din index.html): C → Telegram, o → Instagram, e → Facebook,
// a → Threads, d → TikTok. Logo-urile sunt cele de pe site-ul FOXCO.
const SOCIAL = {
  telegram: asset('social/telegram.svg'),
  instagram: asset('social/instagram.svg'),
  facebook: asset('social/facebook.svg'),
  threads: asset('social/threads.svg'),
  tiktok: asset('social/tiktok.svg')
};

const heroTitle = document.querySelector('#hero-title');
if (heroTitle) initLogoSwap(heroTitle, SOCIAL);

// „Clienți” din titlu: Tech Text cu setările din demo-ul ReactBits (presetul
// Vector), desenat peste textul real, fără pătrățelele care zboară în jurul
// literei. Marginea de 48 px lasă loc cadrului și etichetelor; literele trase
// se mută pe stratul de peste tot ecranul. Ca restul titlului, C devine la
// hover logo-ul Telegram, iar e pe cel Facebook.
const techWord = document.querySelector('[data-tech-text]');
if (techWord) {
  createTechText(techWord, {
    text: techWord.textContent.trim(),
    specks: 0,
    inline: { pad: 48 },
    swaps: {
      0: { src: SOCIAL.telegram, label: 'Telegram' },
      3: { src: SOCIAL.facebook, label: 'Facebook' }
    }
  });
}

// Serviciile (648:192): centrele cardurilor față de mijlocul grupului de
// 1401 × 534 px și înclinările lor, din machetă. Sub 900 px stau pe un rând.
const SERVICE_CARDS = {
  width: 1401,
  minWidth: 900,
  slots: [
    { x: -506.24, y: -27.12, rotate: 8.34 },
    { x: -248.4, y: 35.42, rotate: -12.2 },
    { x: 1.4, y: -27.12, rotate: 10.35 },
    { x: 255.22, y: -27.12, rotate: -16.21 },
    { x: 510.2, y: 15.98, rotate: 6.96 }
  ]
};

const serviceCards = document.querySelector('[data-bounce-cards]');
if (serviceCards) createBounceCards(serviceCards, SERVICE_CARDS);

const clientsBand = document.querySelector('.clients__viewport');
if (clientsBand) initClientsMarquee(clientsBand);

const systemStage = document.querySelector('.system__stage');
if (systemStage) initSystemStage(systemStage);

const process = document.querySelector('#proces');
if (process) initStepSlider(process);

const planner = document.querySelector('[data-planner]');
if (planner) initPlanner(planner);

const dashboard = document.querySelector('.dashboard');
if (dashboard) initDashboardTabs(dashboard);

const langMenu = document.querySelector('[data-lang-menu]');
if (langMenu) initLangMenu(langMenu);

const siteHeader = document.querySelector('.site-header');
if (siteHeader) initSiteMenu(siteHeader);
