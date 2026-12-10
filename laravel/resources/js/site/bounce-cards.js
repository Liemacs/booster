/* =============================================================================
 * Bounce Cards — componenta ReactBits, fără React
 * https://www.reactbits.dev/components/bounce-cards
 *
 * Arcurile (apariția pe rând, cu săritură, ridicarea cardului de sub cursor,
 * împingerea vecinilor, „bobârnacul" la clic) și alegerea cardului după
 * poziția cursorului sunt cele din sursa ReactBits
 * (src/content/Components/BounceCards).
 *
 * Adăugiri pentru pagină:
 * - cardurile sunt copiii containerului (conținut, nu imagini), cu lățimea și
 *   înălțimea lor;
 * - pozițiile (`slots`, față de centru) sunt cele din machetă, pentru un
 *   container de `width` px; pe unul mai îngust cardurile se apropie;
 * - apariția pornește când containerul intră în ecran (clasa `is-visible`);
 * - sub `minWidth` evantaiul se oprește: `data-layout="row"`, iar cardurile
 *   stau în rândul din CSS.
 * ========================================================================== */

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

/**
 * Pornește Bounce Cards pe `root`.
 * @returns {{ destroy: () => void } | null}
 */
export function createBounceCards(root, options = {}) {
  const cards = root ? [...root.children] : [];
  if (!cards.length) return null;
  const {
    slots: designSlots = [],
    width: designWidth = 1400,
    minWidth = 0,
    animationDelay = 0.5,
    animationStagger = 0.06,
    bounciness = 0.6,
    enableHover = true,
    pushDistance = 160,
    hoverScale = 1.06
  } = options;

  const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
  const delay = Math.max(0, animationDelay);
  const stagger = Math.max(0, animationStagger);
  const bounce = clamp(bounciness, 0, 1);
  const lift = clamp(hoverScale, 0.5, 2);
  const bodies = [];
  const state = { hovered: -1, time: 0, layer: -1, started: false };
  let slots = [];
  let cardWidth = 1;
  let cardHeight = 1;
  let push = pushDistance;
  let fan = null;
  let raf = 0;
  let last = performance.now();
  let alive = true;

  const step = (value, velocity, target, stiffness, damping, dt) => {
    const next = velocity + ((target - value) * stiffness - velocity * damping) * dt;
    return [value + next * dt, next];
  };

  const paint = (el, card) => {
    el.style.transform = `translate(-50%, -50%) translate3d(${card.x.toFixed(2)}px, ${card.y.toFixed(2)}px, 0) rotate(${card.rotate.toFixed(3)}deg) scale(${Math.max(0, card.scale).toFixed(4)})`;
  };

  const frame = now => {
    raf = 0;
    if (!alive || !fan || !state.started) return;
    const dt = Math.min(1 / 30, Math.max(1 / 240, (now - last) / 1000));
    last = now;
    state.time += dt;

    const hovered = enableHover ? state.hovered : -1;
    const popStiffness = 170;
    const popDamping = 2 * (1 - 0.85 * bounce) * Math.sqrt(popStiffness);
    const moveStiffness = 210;
    const moveDamping = 2 * (reduce ? 1 : 0.72) * Math.sqrt(moveStiffness);
    const substeps = Math.ceil(dt / (1 / 240));
    const h = dt / substeps;
    let moving = 0;

    cards.forEach((el, i) => {
      const card = bodies[i];
      const slot = slots[i];
      if (!card || !slot) return;
      const appeared = reduce || state.time - card.born >= delay + i * stagger;
      let targetX = slot.x;
      let targetY = slot.y;
      let targetRotate = slot.rotate;
      let targetScale = appeared ? 1 : 0;
      if (hovered >= 0 && appeared) {
        if (i === hovered) {
          targetY = slot.y - cardHeight * 0.04;
          targetRotate = 0;
          targetScale = lift;
        } else {
          targetX = slot.x + Math.sign(i - hovered) * push;
        }
      }
      for (let k = 0; k < substeps; k++) {
        [card.x, card.vx] = step(card.x, card.vx, targetX, moveStiffness, moveDamping, h);
        [card.y, card.vy] = step(card.y, card.vy, targetY, moveStiffness, moveDamping, h);
        [card.rotate, card.vr] = step(card.rotate, card.vr, targetRotate, moveStiffness, moveDamping, h);
        if (reduce) {
          card.scale = targetScale;
          card.vs = 0;
        } else {
          [card.scale, card.vs] = step(card.scale, card.vs, targetScale, popStiffness, popDamping, h);
        }
      }
      moving +=
        Math.abs(card.vx) +
        Math.abs(card.vy) +
        Math.abs(card.vr) +
        Math.abs(card.vs) * 100 +
        Math.abs(targetX - card.x) +
        Math.abs(targetY - card.y) +
        Math.abs(targetRotate - card.rotate) +
        Math.abs(targetScale - card.scale) * 100 +
        (appeared ? 0 : 1);
      paint(el, card);
    });

    if (state.layer !== hovered) {
      state.layer = hovered;
      cards.forEach((el, i) => {
        el.style.zIndex = i === hovered ? String(cards.length + 1) : String(i + 1);
        el.toggleAttribute('data-active', i === hovered);
      });
    }

    if (moving > 0.02) raf = requestAnimationFrame(frame);
  };

  const wake = () => {
    if (raf || !alive || !fan || !state.started) return;
    last = performance.now();
    raf = requestAnimationFrame(frame);
  };

  const start = () => {
    if (state.started) return;
    state.started = true;
    cards.forEach((_, i) => {
      const slot = slots[i] ?? designSlots[i] ?? { x: 0, y: 0, rotate: 0 };
      bodies[i] = { x: slot.x, y: slot.y, rotate: slot.rotate, scale: reduce ? 1 : 0, vx: 0, vy: 0, vr: 0, vs: 0, born: state.time };
    });
    wake();
  };

  // Pe lățimea machetei evantaiul e cel din Figma; mai îngust, cardurile se
  // apropie (mărimea lor rămâne), iar sub `minWidth` trec în rândul din CSS.
  const layout = () => {
    const width = root.clientWidth;
    const next = width >= minWidth;
    if (next !== fan) {
      fan = next;
      root.dataset.layout = fan ? 'fan' : 'row';
      cancelAnimationFrame(raf);
      raf = 0;
      state.hovered = -1;
      state.layer = -2;
      if (!fan) {
        cards.forEach(el => {
          el.style.transform = '';
          el.style.zIndex = '';
          el.removeAttribute('data-active');
        });
        return;
      }
    }
    if (!fan) return;
    cardWidth = cards[0].offsetWidth || 1;
    cardHeight = cards[0].offsetHeight || 1;
    const squeeze = clamp((width - cardWidth) / Math.max(1, designWidth - cardWidth), 0, 1);
    slots = designSlots.map(slot => ({ x: slot.x * squeeze, y: slot.y, rotate: slot.rotate }));
    push = pushDistance * Math.max(0.6, squeeze);
    if (!state.started) {
      cards.forEach((el, i) => paint(el, { ...(slots[i] ?? { x: 0, y: 0, rotate: 0 }), scale: reduce ? 1 : 0 }));
    }
    wake();
  };

  const pick = event => {
    const rect = root.getBoundingClientRect();
    const px = event.clientX - rect.left - rect.width / 2;
    const py = event.clientY - rect.top - rect.height / 2;
    let best = -1;
    let distance = Infinity;
    slots.forEach((slot, i) => {
      const gap = Math.abs(px - slot.x);
      if (gap < distance) {
        distance = gap;
        best = i;
      }
    });
    if (best < 0) return -1;
    const slot = slots[best];
    if (Math.abs(py - slot.y) > cardHeight / 2 + 12 || distance > cardWidth / 2 + 12) return -1;
    if (state.hovered >= 0 && state.hovered !== best) {
      const current = slots[state.hovered];
      if (current && Math.abs(px - current.x) - distance < 6) return state.hovered;
    }
    return best;
  };

  const onMove = event => {
    if (!fan) return;
    const next = pick(event);
    if (next !== state.hovered) {
      state.hovered = next;
      wake();
    }
  };
  const onLeave = () => {
    if (state.hovered !== -1) {
      state.hovered = -1;
      wake();
    }
  };
  const onClick = event => {
    if (!fan) return;
    const index = pick(event);
    if (index < 0) return;
    const card = bodies[index];
    if (card && !reduce) card.vs -= 2.2;
    wake();
  };
  const onFocus = event => {
    const index = cards.findIndex(el => el.contains(event.target));
    if (index >= 0 && fan) {
      state.hovered = index;
      wake();
    }
  };

  root.addEventListener('pointermove', onMove);
  root.addEventListener('pointerdown', onMove);
  root.addEventListener('pointerleave', onLeave);
  root.addEventListener('click', onClick);
  root.addEventListener('focusin', onFocus);
  root.addEventListener('focusout', onLeave);

  const resizeObserver = new ResizeObserver(layout);
  resizeObserver.observe(root);
  const intersectionObserver = new IntersectionObserver(
    ([entry]) => {
      if (!entry.isIntersecting) return;
      root.classList.add('is-visible');
      start();
      intersectionObserver.disconnect();
    },
    { threshold: 0.25 }
  );
  intersectionObserver.observe(root);
  layout();
  if (reduce) start();

  return {
    destroy() {
      alive = false;
      cancelAnimationFrame(raf);
      resizeObserver.disconnect();
      intersectionObserver.disconnect();
      root.removeEventListener('pointermove', onMove);
      root.removeEventListener('pointerdown', onMove);
      root.removeEventListener('pointerleave', onLeave);
      root.removeEventListener('click', onClick);
      root.removeEventListener('focusin', onFocus);
      root.removeEventListener('focusout', onLeave);
      delete root.dataset.layout;
      cards.forEach(el => {
        el.style.transform = '';
        el.style.zIndex = '';
        el.removeAttribute('data-active');
      });
    }
  };
}
