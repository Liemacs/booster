/* =============================================================================
 * Banda de clienți — curge singură și se poate trage
 *
 * Preia mișcarea animației CSS: banda înaintează cu ~44 px pe secundă, iar cu
 * mouse-ul sau degetul o apuci și o tragi în orice parte. La eliberare își
 * păstrează elanul, apoi revine treptat la viteza obișnuită. Lista e de două
 * ori în bandă, deci poziția se reia după o perioadă (jumătatea benzii), fără
 * salt. Cu mișcare redusă banda stă pe loc, dar se poate trage.
 * ========================================================================== */

const SPEED = 44;
const RETURN = 2.5;
const MAX_FLING = 3000;

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

export function initClientsMarquee(viewport) {
  const track = viewport.querySelector('.clients__track');
  if (!track) return;
  const cruise = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : SPEED;

  let period = 1;
  let x = 0;
  let velocity = cruise;
  let last = 0;
  let frame = 0;
  let visible = false;
  let drag = null;

  const measure = () => {
    const items = track.children;
    const half = items.length / 2;
    if (half >= 1) period = items[half].offsetLeft - items[0].offsetLeft || 1;
  };

  const render = () => {
    const offset = ((x % period) + period) % period;
    track.style.transform = `translate3d(${-offset}px, 0, 0)`;
  };

  const tick = now => {
    frame = 0;
    const dt = last ? Math.min((now - last) / 1000, 0.05) : 0;
    last = now;
    if (!drag) {
      velocity += (cruise - velocity) * Math.min(1, dt * RETURN);
      x += velocity * dt;
    }
    render();
    if (visible && (drag || cruise || Math.abs(velocity) > 0.5)) frame = requestAnimationFrame(tick);
    else last = 0;
  };

  const start = () => {
    if (!frame) frame = requestAnimationFrame(tick);
  };

  viewport.addEventListener('pointerdown', event => {
    if (event.button !== 0) return;
    drag = { id: event.pointerId, from: event.clientX, origin: x, samples: [{ x: event.clientX, t: event.timeStamp }] };
    viewport.setPointerCapture?.(event.pointerId);
    viewport.classList.add('is-dragging');
    velocity = 0;
    start();
  });

  viewport.addEventListener('pointermove', event => {
    if (!drag || drag.id !== event.pointerId) return;
    x = drag.origin - (event.clientX - drag.from);
    drag.samples.push({ x: event.clientX, t: event.timeStamp });
    if (drag.samples.length > 6) drag.samples.shift();
    start();
  });

  // La eliberare banda pleacă cu viteza ultimelor mișcări; dacă degetul a
  // stat pe loc înainte, nu mai are elan.
  const release = event => {
    if (!drag || drag.id !== event.pointerId) return;
    const first = drag.samples[0];
    const latest = drag.samples[drag.samples.length - 1];
    const span = latest.t - first.t;
    const fresh = event.timeStamp - latest.t < 100;
    velocity = span > 0 && fresh ? clamp((-(latest.x - first.x) / span) * 1000, -MAX_FLING, MAX_FLING) : 0;
    drag = null;
    viewport.classList.remove('is-dragging');
    start();
  };

  viewport.addEventListener('pointerup', release);
  viewport.addEventListener('pointercancel', release);
  viewport.addEventListener('dragstart', event => event.preventDefault());

  new ResizeObserver(() => {
    measure();
    render();
  }).observe(track);

  new IntersectionObserver(entries => {
    visible = entries.some(entry => entry.isIntersecting);
    if (visible) start();
  }).observe(viewport);

  viewport.classList.add('is-draggable');
  measure();
  render();
}
