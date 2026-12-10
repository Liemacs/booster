/* =============================================================================
 * Scena din „Sistemul" — apariția la derulare și paralaxa
 *
 * Scrie pe .system__stage trei variabile, din care CSS-ul mișcă fiecare strat
 * după adâncimea lui (--depth):
 *   --px, --py — cursorul pe scenă, de la −1 la 1 (doar cu mouse-ul);
 *   --sy       — locul scenei în ecran: −1 când intră jos, 1 când iese sus.
 * Cursorul e urmărit cu o mică întârziere, ca straturile să plutească.
 * Clasele is-pending / is-visible pornesc apariția pe rând a cardurilor.
 * Cu mișcare redusă nu face nimic: compoziția rămâne cea din machetă.
 * ========================================================================== */

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

export function initSystemStage(stage) {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  if (!('IntersectionObserver' in window)) return;

  const mouse = window.matchMedia('(hover: hover) and (pointer: fine)');
  const target = { x: 0, y: 0 };
  const current = { x: 0, y: 0 };
  let frame = 0;
  let near = false;

  const render = () => {
    frame = 0;
    const rect = stage.getBoundingClientRect();
    const view = window.innerHeight;
    const scroll = clamp((view / 2 - (rect.top + rect.height / 2)) / ((view + rect.height) / 2), -1, 1);
    current.x += (target.x - current.x) * 0.1;
    current.y += (target.y - current.y) * 0.1;
    stage.style.setProperty('--px', current.x.toFixed(4));
    stage.style.setProperty('--py', current.y.toFixed(4));
    stage.style.setProperty('--sy', scroll.toFixed(4));
    if (Math.abs(target.x - current.x) > 0.001 || Math.abs(target.y - current.y) > 0.001) request();
  };

  const request = () => {
    if (!frame && near) frame = requestAnimationFrame(render);
  };

  stage.addEventListener('pointermove', event => {
    if (event.pointerType !== 'mouse' || !mouse.matches) return;
    const rect = stage.getBoundingClientRect();
    target.x = clamp(((event.clientX - rect.left) / rect.width) * 2 - 1, -1, 1);
    target.y = clamp(((event.clientY - rect.top) / rect.height) * 2 - 1, -1, 1);
    request();
  });

  stage.addEventListener('pointerleave', () => {
    target.x = 0;
    target.y = 0;
    request();
  });

  window.addEventListener('scroll', request, { passive: true });
  window.addEventListener('resize', request);

  // Paralaxa lucrează doar cât scena e aproape de ecran.
  new IntersectionObserver(
    entries => {
      near = entries.some(entry => entry.isIntersecting);
      request();
    },
    { rootMargin: '25% 0px' }
  ).observe(stage);

  // Apariția: straturile stau ascunse până intră scena în ecran.
  stage.classList.add('is-pending');
  const reveal = new IntersectionObserver(
    entries => {
      if (!entries.some(entry => entry.isIntersecting)) return;
      stage.classList.replace('is-pending', 'is-visible');
      reveal.disconnect();
    },
    { threshold: 0.2 }
  );
  reveal.observe(stage);
}
