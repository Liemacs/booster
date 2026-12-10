/*
 * Hero-ul primei pagini: galeria cu studiile de caz (Circular Gallery, ReactBits), literele care devin
 * logo-uri și cuvântul animat din titlu (Tech Text, ReactBits). Imaginile vin din pagină (data-*), cu
 * adresele lor din Vite.
 */
import { createCircularGallery } from './circular-gallery.js';
import { composeCreatorCards } from './creator-cards.js';
import { initLogoSwap } from './logo-swap.js';
import { createTechText } from './tech-text.js';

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
    texture: host.dataset.texture,
    dot: host.dataset.dot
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


export function initHero(hero) {
  initGallery(hero).catch(error => console.error('Galeria din hero nu a pornit:', error));

  const title = hero.querySelector('#hero-title');
  if (!title) return;

  // Literele din titlu care seamănă cu o rețea devin la hover logo-ul ei.
  const social = JSON.parse(title.dataset.logos ?? '{}');
  initLogoSwap(title, social);

  // Cuvântul animat: desenat peste textul real, fără pătrățelele care zboară în jurul literei. Marginea
  // de 48 px lasă loc cadrului și etichetelor. Ca restul titlului, C devine la hover logo-ul Telegram,
  // iar e pe cel Facebook.
  const word = title.querySelector('[data-tech-text]');
  if (!word) return;
  createTechText(word, {
    text: word.textContent.trim(),
    specks: 0,
    inline: { pad: 48 },
    swaps: {
      0: { src: social.telegram, label: 'Telegram' },
      3: { src: social.facebook, label: 'Facebook' }
    }
  });
}
